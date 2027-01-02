<?php

namespace App\Models;

use App\Database\Db;
use App\Services\CaseNumberGenerator;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

final class BreakdownCall
{
    private const STATUS_LABELS = [
        'open' => 'Open',
        'accepted' => 'Aangenomen',
        'en_route' => 'Onderweg',
        'arrived' => 'Aangekomen',
        'completed' => 'Afgerond',
        'cancelled' => 'Geannuleerd',
    ];

    // Toegelaten volgorde: elke status kan maar naar één volgende status.
    private const NEXT_STATUS = [
        'accepted' => 'en_route',
        'en_route' => 'arrived',
        'arrived' => 'completed',
    ];

    private const CREATE_LOCK = 'pechverhelping_new_call';

    private const SELECT_CALLS =
        'SELECT c.id,
                c.dossier_number,
                c.status,
                c.location_address,
                c.problem_description,
                c.contact_phone,
                c.contact_email,
                c.customer_fee_excl_vat,
                c.technician_payout,
                c.resolution_notes,
                c.created_at,
                c.accepted_at,
                c.en_route_at,
                c.arrived_at,
                c.completed_at,
                (
                    SELECT MAX(h.changed_at)
                    FROM call_status_history h
                    WHERE h.call_id = c.id AND h.status = \'cancelled\'
                ) AS cancelled_at,
                u.first_name,
                u.last_name,
                v.license_plate,
                v.brand,
                v.model,
                r.name AS region_name,
                t.first_name AS technician_first_name,
                t.last_name AS technician_last_name
         FROM breakdown_calls c
         INNER JOIN users u ON u.id = c.customer_id
         INNER JOIN vehicles v ON v.id = c.vehicle_id
         INNER JOIN regions r ON r.id = c.region_id
         LEFT JOIN users t ON t.id = c.technician_id';

    private int $id;
    private string $dossierNumber;
    private string $status;
    private string $address;
    private string $problem;
    private string $phone;
    private string $email;
    private float $customerFee;
    private string $customerName;
    private string $licensePlate;
    private string $vehicleName;
    private string $regionName;
    private ?string $technicianName;
    private ?string $notes;
    private ?float $payout;
    private DateTimeImmutable $createdAt;
    private ?string $cancelledAt;
    private array $statusTimes;

    private function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->dossierNumber = (string) $row['dossier_number'];
        $this->status = (string) $row['status'];
        $this->address = (string) $row['location_address'];
        $this->problem = (string) $row['problem_description'];
        $this->phone = (string) $row['contact_phone'];
        $this->email = (string) $row['contact_email'];
        $this->customerFee = (float) $row['customer_fee_excl_vat'];
        $this->customerName = $row['first_name'] . ' ' . $row['last_name'];
        $this->licensePlate = (string) $row['license_plate'];
        $this->vehicleName = $row['brand'] . ' ' . $row['model'];
        $this->regionName = (string) $row['region_name'];
        $this->technicianName = $row['technician_first_name'] === null
            ? null
            : $row['technician_first_name'] . ' ' . $row['technician_last_name'];
        $this->notes = $row['resolution_notes'];
        $this->payout = $row['technician_payout'] === null ? null : (float) $row['technician_payout'];
        $this->createdAt = new DateTimeImmutable($row['created_at']);
        $this->cancelledAt = $row['cancelled_at'];
        $this->statusTimes = [
            'open' => $row['created_at'],
            'accepted' => $row['accepted_at'],
            'en_route' => $row['en_route_at'],
            'arrived' => $row['arrived_at'],
            'completed' => $row['completed_at'],
        ];
    }

    /**
     * Open oproepen van één regio, de oudste eerst.
     *
     * @return self[]
     */
    public static function findOpenByRegion(int $regionId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.region_id = :region_id
               AND c.status = :open_status
               AND c.technician_id IS NULL
             ORDER BY c.created_at, c.id'
        );
        $statement->execute(['region_id' => $regionId, 'open_status' => 'open']);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Alle open oproepen, de oudste eerst.
     *
     * @return self[]
     */
    public static function findAllOpen(): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.status = :open_status
               AND c.technician_id IS NULL
             ORDER BY c.created_at, c.id'
        );
        $statement->execute(['open_status' => 'open']);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Oproepen die deze dépanneur aannam en die nog niet afgesloten zijn.
     *
     * @return self[]
     */
    public static function findActiveByTechnician(int $technicianId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.technician_id = :technician_id
               AND c.status IN (:accepted_status, :en_route_status, :arrived_status)
             ORDER BY c.accepted_at, c.id'
        );
        $statement->execute([
            'technician_id' => $technicianId,
            'accepted_status' => 'accepted',
            'en_route_status' => 'en_route',
            'arrived_status' => 'arrived',
        ]);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Lopende oproepen van een klant, plus wat in de laatste 24 uur afgerond is.
     *
     * @return self[]
     */
    public static function findCurrentByCustomer(int $customerId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.customer_id = :customer_id
               AND (
                   c.status IN (:open_status, :accepted_status, :en_route_status, :arrived_status)
                   OR (c.status = :completed_status AND c.completed_at >= NOW() - INTERVAL 1 DAY)
               )
             ORDER BY c.created_at DESC, c.id DESC'
        );
        $statement->execute([
            'customer_id' => $customerId,
            'open_status' => 'open',
            'accepted_status' => 'accepted',
            'en_route_status' => 'en_route',
            'arrived_status' => 'arrived',
            'completed_status' => 'completed',
        ]);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Alle oproepen van een klant, de nieuwste eerst.
     *
     * @return self[]
     */
    public static function findAllByCustomer(int $customerId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.customer_id = :customer_id
             ORDER BY c.created_at DESC, c.id DESC'
        );
        $statement->execute(['customer_id' => $customerId]);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Alle oproepen van iedereen, de nieuwste eerst. Enkel voor de admin.
     *
     * @return self[]
     */
    public static function findAll(): array
    {
        $rows = Db::getInstance()->getConnection()
            ->query(self::SELECT_CALLS . ' ORDER BY c.created_at DESC, c.id DESC')
            ->fetchAll();

        return self::createFromRows($rows);
    }

    /**
     * Zonder controle van wie de oproep is: enkel voor de admin.
     */
    public static function findById(int $callId): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(self::SELECT_CALLS . ' WHERE c.id = :id');
        $statement->execute(['id' => $callId]);
        $row = $statement->fetch();

        return $row === false ? null : new self($row);
    }

    /**
     * Geeft null als de oproep niet bestaat of niet van deze klant is.
     */
    public static function findByIdForCustomer(int $callId, int $customerId): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.id = :id
               AND c.customer_id = :customer_id'
        );
        $statement->execute(['id' => $callId, 'customer_id' => $customerId]);
        $row = $statement->fetch();

        return $row === false ? null : new self($row);
    }

    /**
     * Geeft null als de oproep niet bestaat of niet bij deze dépanneur hoort.
     */
    public static function findByIdForTechnician(int $callId, int $technicianId): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.id = :id
               AND c.technician_id = :technician_id'
        );
        $statement->execute(['id' => $callId, 'technician_id' => $technicianId]);
        $row = $statement->fetch();

        return $row === false ? null : new self($row);
    }

    public static function countInMembershipYear(int $membershipId): int
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT COUNT(*)
             FROM breakdown_calls
             WHERE membership_id = :membership_id
               AND status <> :cancelled_status'
        );
        $statement->execute([
            'membership_id' => $membershipId,
            'cancelled_status' => 'cancelled',
        ]);

        return (int) $statement->fetchColumn();
    }

    /**
     * Maakt een oproep, optionele extra-betalingsregel en statusgeschiedenis in één transactie.
     * Geeft null als er intussen een andere oproep bijkwam: dan klopt het volgnummer niet meer.
     *
     * @param array<string, mixed> $data
     * @return array{id: int, dossier_number: string}|null
     */
    public static function create(array $data): ?array
    {
        $connection = Db::getInstance()->getConnection();

        // Eén nieuwe oproep tegelijk: anders krijgen twee klanten hetzelfde dossiernummer,
        // of zijn twee oproepen van dezelfde klant allebei de gratis 3e.
        $statement = $connection->prepare('SELECT GET_LOCK(:name, :seconds)');
        $statement->execute(['name' => self::CREATE_LOCK, 'seconds' => 10]);
        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('The lock for a new breakdown call could not be obtained.');
        }

        try {
            return self::insertWithHistory($data);
        } finally {
            $connection->prepare('DO RELEASE_LOCK(:name)')->execute(['name' => self::CREATE_LOCK]);
        }
    }

    private static function insertWithHistory(array $data): ?array
    {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            if (self::countInMembershipYear((int) $data['membership_id']) + 1 !== (int) $data['call_number_in_year']) {
                $connection->rollBack();

                return null;
            }

            $dossierNumber = CaseNumberGenerator::generate($connection);

            $statement = $connection->prepare(
                'INSERT INTO breakdown_calls (
                    dossier_number,
                    customer_id,
                    vehicle_id,
                    membership_id,
                    region_id,
                    status,
                    location_address,
                    location_lat,
                    location_lng,
                    problem_description,
                    contact_phone,
                    contact_email,
                    call_number_in_year,
                    is_extra_paid,
                    warning_acknowledged,
                    customer_fee_excl_vat
                 ) VALUES (
                    :dossier_number,
                    :customer_id,
                    :vehicle_id,
                    :membership_id,
                    :region_id,
                    :status,
                    :location_address,
                    :location_lat,
                    :location_lng,
                    :problem_description,
                    :contact_phone,
                    :contact_email,
                    :call_number_in_year,
                    :is_extra_paid,
                    :warning_acknowledged,
                    :customer_fee_excl_vat
                 )'
            );
            $statement->execute([
                'dossier_number' => $dossierNumber,
                'customer_id' => (int) $data['customer_id'],
                'vehicle_id' => (int) $data['vehicle_id'],
                'membership_id' => (int) $data['membership_id'],
                'region_id' => (int) $data['region_id'],
                'status' => 'open',
                'location_address' => (string) $data['location_address'],
                'location_lat' => $data['location_lat'],
                'location_lng' => $data['location_lng'],
                'problem_description' => (string) $data['problem_description'],
                'contact_phone' => (string) $data['contact_phone'],
                'contact_email' => (string) $data['contact_email'],
                'call_number_in_year' => (int) $data['call_number_in_year'],
                'is_extra_paid' => (int) $data['is_extra_paid'],
                'warning_acknowledged' => (int) ($data['warning_acknowledged'] ?? 0),
                'customer_fee_excl_vat' => (float) $data['customer_fee_excl_vat'],
            ]);
            $callId = (int) $connection->lastInsertId();

            if ((int) $data['is_extra_paid'] === 1) {
                Payment::createForExtraCall([
                    'customer_id' => (int) $data['customer_id'],
                    'membership_id' => (int) $data['membership_id'],
                    'call_id' => $callId,
                    'amount_excl_vat' => (float) $data['customer_fee_excl_vat'],
                ], $connection);
            }

            CallStatusHistory::add($callId, 'open', (int) $data['customer_id']);

            $connection->commit();

            return ['id' => $callId, 'dossier_number' => $dossierNumber];
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Geeft false als de oproep al aangenomen is, niet meer open staat of niet in deze regio ligt.
     */
    public static function accept(int $callId, int $technicianId, int $regionId): bool
    {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            // De WHERE controleert en wijzigt in één stap: van twee dépanneurs lukt het er maar één.
            $statement = $connection->prepare(
                'UPDATE breakdown_calls
                 SET technician_id = :technician_id,
                     status = :accepted_status,
                     accepted_at = NOW()
                 WHERE id = :id
                   AND region_id = :region_id
                   AND status = :open_status
                   AND technician_id IS NULL'
            );
            $statement->execute([
                'technician_id' => $technicianId,
                'accepted_status' => 'accepted',
                'id' => $callId,
                'region_id' => $regionId,
                'open_status' => 'open',
            ]);

            if ($statement->rowCount() !== 1) {
                $connection->rollBack();

                return false;
            }

            $statement = $connection->prepare(
                'INSERT INTO call_status_history (call_id, status, changed_by)
                 VALUES (:call_id, :status, :changed_by)'
            );
            $statement->execute([
                'call_id' => $callId,
                'status' => 'accepted',
                'changed_by' => $technicianId,
            ]);

            $connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * De admin wijst een dépanneur toe. Geeft false als de oproep niet meer open staat:
     * van twee admins tegelijk lukt het er maar één.
     */
    public static function assignTechnician(int $callId, int $technicianId, int $adminId): bool
    {
        return self::updateWithHistory(
            'UPDATE breakdown_calls
             SET technician_id = :technician_id,
                 status = :new_status,
                 accepted_at = NOW()
             WHERE id = :id
               AND status = :open_status
               AND technician_id IS NULL',
            [
                'technician_id' => $technicianId,
                'new_status' => 'accepted',
                'id' => $callId,
                'open_status' => 'open',
            ],
            $callId,
            'accepted',
            $adminId
        );
    }

    /**
     * Zet de oproep op en_route of arrived. Afsluiten gebeurt met complete().
     * Geeft false als de oproep niet van deze dépanneur is of als de volgorde niet klopt.
     */
    public static function updateStatus(int $callId, int $technicianId, string $newStatus): bool
    {
        return match ($newStatus) {
            'en_route' => self::changeStatus(
                $callId,
                $technicianId,
                $newStatus,
                'UPDATE breakdown_calls
                 SET status = :new_status, en_route_at = NOW()
                 WHERE id = :id
                   AND technician_id = :technician_id
                   AND status = :previous_status'
            ),
            'arrived' => self::changeStatus(
                $callId,
                $technicianId,
                $newStatus,
                'UPDATE breakdown_calls
                 SET status = :new_status, arrived_at = NOW()
                 WHERE id = :id
                   AND technician_id = :technician_id
                   AND status = :previous_status'
            ),
            default => false,
        };
    }

    /**
     * Sluit het dossier af met notities en de uitbetaling per oproep (standaard 100 euro).
     */
    public static function complete(int $callId, int $technicianId, string $notes): bool
    {
        return self::changeStatus(
            $callId,
            $technicianId,
            'completed',
            'UPDATE breakdown_calls
             SET status = :new_status,
                 completed_at = NOW(),
                 resolution_notes = :notes,
                 technician_payout = (
                     SELECT t.payout_per_call FROM technicians t WHERE t.user_id = breakdown_calls.technician_id
                 )
             WHERE id = :id
               AND technician_id = :technician_id
               AND status = :previous_status',
            ['notes' => $notes]
        );
    }

    /**
     * Annuleert een oproep van deze klant zolang er nog niemand onderweg is.
     * Vertrekt de dépanneur op hetzelfde moment, dan lukt maar één van de twee wijzigingen.
     */
    public static function cancel(int $callId, int $customerId): bool
    {
        return self::updateWithHistory(
            'UPDATE breakdown_calls
             SET status = :new_status
             WHERE id = :id
               AND customer_id = :customer_id
               AND status IN (:open_status, :accepted_status)',
            [
                'new_status' => 'cancelled',
                'id' => $callId,
                'customer_id' => $customerId,
                'open_status' => 'open',
                'accepted_status' => 'accepted',
            ],
            $callId,
            'cancelled',
            $customerId
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getDossierNumber(): string
    {
        return $this->dossierNumber;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getProblem(): string
    {
        return $this->problem;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Wat de klant extra betaalt voor deze oproep, excl. btw. 0 = inbegrepen in het lidmaatschap.
     */
    public function getCustomerFee(): float
    {
        return $this->customerFee;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function getLicensePlate(): string
    {
        return $this->licensePlate;
    }

    public function getStatusLabel(): string
    {
        return self::STATUS_LABELS[$this->status];
    }

    /**
     * De volgende toegelaten status, of null als de oproep afgesloten is.
     */
    public function getNextStatus(): ?string
    {
        return self::NEXT_STATUS[$this->status] ?? null;
    }

    public function getVehicleName(): string
    {
        return $this->vehicleName;
    }

    public function getRegionName(): string
    {
        return $this->regionName;
    }

    public function getTechnicianName(): ?string
    {
        return $this->technicianName;
    }

    /**
     * Afgerond of geannuleerd: de status wijzigt niet meer.
     */
    public function isClosed(): bool
    {
        return in_array($this->status, ['completed', 'cancelled'], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['open', 'accepted'], true);
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Eén zin voor de klant over wat er nu gebeurt.
     */
    public function getCustomerMessage(): string
    {
        return match ($this->status) {
            'open' => 'We zoeken een pechverhelper',
            'accepted' => $this->technicianName . ' heeft je oproep aangenomen',
            'en_route' => $this->technicianName . ' is onderweg',
            'arrived' => $this->technicianName . ' is aangekomen',
            'completed' => 'Je oproep is afgerond',
            'cancelled' => 'Je oproep is geannuleerd',
        };
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getPayout(): ?float
    {
        return $this->payout;
    }

    /**
     * Het verloop van de oproep. Elke stap heeft een status, een naam, een tijdstip (null = nog
     * niet gebeurd) en state: done, current of todo.
     */
    public function getTimeline(): array
    {
        $steps = [];

        foreach ($this->statusTimes as $status => $time) {
            // Na een annulatie komen er geen stappen meer bij.
            if ($this->status === 'cancelled' && $time === null) {
                continue;
            }

            $steps[] = $this->createStep(
                $status,
                $status === 'open' ? 'Oproep verstuurd' : self::STATUS_LABELS[$status],
                $time
            );
        }

        if ($this->status === 'cancelled') {
            $steps[] = $this->createStep('cancelled', self::STATUS_LABELS['cancelled'], $this->cancelledAt);
        }

        return $steps;
    }

    /**
     * De gegevens die het dashboard van de dépanneur als JSON krijgt.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'dossierNumber' => $this->getDossierNumber(),
            'status' => $this->getStatus(),
            'statusLabel' => $this->getStatusLabel(),
            'address' => $this->getAddress(),
            'problem' => $this->getProblem(),
            'phone' => $this->getPhone(),
            'customerName' => $this->getCustomerName(),
            'licensePlate' => $this->getLicensePlate(),
        ];
    }

    /**
     * Wijzigt de status enkel als de oproep van deze dépanneur is en nu de vorige status heeft.
     * $sql is vaste tekst uit deze klasse; gegevens van de gebruiker gaan via $values.
     */
    private static function changeStatus(
        int $callId,
        int $technicianId,
        string $newStatus,
        string $sql,
        array $values = []
    ): bool {
        return self::updateWithHistory(
            $sql,
            $values + [
                'new_status' => $newStatus,
                'id' => $callId,
                'technician_id' => $technicianId,
                'previous_status' => array_search($newStatus, self::NEXT_STATUS, true),
            ],
            $callId,
            $newStatus,
            $technicianId
        );
    }

    /**
     * Voert de UPDATE en de historiekregel samen uit: allebei of geen van beide.
     * Geeft false als de WHERE geen oproep vond.
     */
    private static function updateWithHistory(
        string $sql,
        array $values,
        int $callId,
        string $newStatus,
        int $changedBy
    ): bool {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            $statement = $connection->prepare($sql);
            $statement->execute($values);

            if ($statement->rowCount() !== 1) {
                $connection->rollBack();

                return false;
            }

            CallStatusHistory::add($callId, $newStatus, $changedBy);
            $connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    private function createStep(string $status, string $label, ?string $time): array
    {
        $date = $time === null ? null : new DateTimeImmutable($time);
        $state = $date === null ? 'todo' : 'done';

        if ($status === $this->status && $status !== 'completed') {
            $state = 'current';
        }

        return [
            'status' => $status,
            'label' => $label,
            'state' => $state,
            'dateTime' => $date?->format('Y-m-d\TH:i'),
            // De datum staat er enkel bij als het niet vandaag was.
            'time' => $date?->format($date->format('Y-m-d') === date('Y-m-d') ? 'H:i' : 'd/m H:i'),
        ];
    }

    private static function createFromRows(array $rows): array
    {
        return array_map(static fn (array $row): self => new self($row), $rows);
    }
}
