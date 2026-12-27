-- Pechverhelping database (MySQL 8 / MariaDB), same schema as the live Combell DB.
-- Import into an EMPTY database (e.g. local XAMPP: create DB `pechverhelping`, then Import this file).
-- 10 tables: users, customers, regions, region_postal_codes, technicians, vehicles,
--            memberships, breakdown_calls, call_status_history, payments.
-- Test logins (all password Test1234!): admin@example.com, jan.peeters@example.com (technician),
--            emma.desmet@example.com (customer). See README for the full list.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 2. Users: customers, technicians (dépanneurs) and admins (company)
CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT,
    role ENUM('customer','technician','admin') NOT NULL DEFAULT 'customer',
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Customers: billing address (straat, huisnummer, postcode, plaats, land), 1-to-1 with users
CREATE TABLE customers (
    user_id INT NOT NULL,
    billing_street VARCHAR(100) NOT NULL,
    billing_number VARCHAR(10) NOT NULL,
    billing_postal_code VARCHAR(10) NOT NULL,
    billing_city VARCHAR(60) NOT NULL,
    billing_country VARCHAR(60) NOT NULL DEFAULT 'België',
    PRIMARY KEY (user_id),
    CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Regions + which postal codes belong to a region (mechanics see calls per region)
CREATE TABLE regions (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_regions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE region_postal_codes (
    postal_code VARCHAR(10) NOT NULL,
    region_id INT NOT NULL,
    PRIMARY KEY (postal_code),
    KEY idx_rpc_region (region_id),
    CONSTRAINT fk_rpc_region FOREIGN KEY (region_id) REFERENCES regions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Technicians: created by an admin (created_by), work in one region, paid per call.
--    availability and last_lat/last_lng are set by the mechanic (last known location, may be empty)
CREATE TABLE technicians (
    user_id INT NOT NULL,
    region_id INT NOT NULL,
    payout_per_call DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    created_by INT NULL,
    availability ENUM('available','busy','offline') NOT NULL DEFAULT 'available',
    last_lat DECIMAL(9,6) NULL,
    last_lng DECIMAL(9,6) NULL,
    PRIMARY KEY (user_id),
    KEY idx_technicians_region (region_id),
    KEY idx_technicians_created_by (created_by),
    CONSTRAINT fk_technicians_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_technicians_region FOREIGN KEY (region_id) REFERENCES regions (id),
    CONSTRAINT fk_technicians_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. Vehicles: a customer can have several; license plate links to all info
CREATE TABLE vehicles (
    id INT NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    license_plate VARCHAR(15) NOT NULL,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    build_year SMALLINT NULL,
    color VARCHAR(30) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicles_plate (license_plate),
    KEY idx_vehicles_customer (customer_id),
    CONSTRAINT fk_vehicles_customer FOREIGN KEY (customer_id) REFERENCES customers (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 7. Memberships: 1 year per vehicle, €200 excl. VAT, 15% discount from the 2nd vehicle, 3 free calls
CREATE TABLE memberships (
    id INT NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    base_price_excl_vat DECIMAL(10,2) NOT NULL DEFAULT 200.00,
    discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    price_excl_vat DECIMAL(10,2) NOT NULL DEFAULT 200.00,
    vat_percent DECIMAL(5,2) NOT NULL DEFAULT 21.00,
    free_calls INT NOT NULL DEFAULT 3,
    status ENUM('pending','active','expired','cancelled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_memberships_customer (customer_id),
    KEY idx_memberships_vehicle (vehicle_id),
    CONSTRAINT fk_memberships_customer FOREIGN KEY (customer_id) REFERENCES customers (user_id),
    CONSTRAINT fk_memberships_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 8. Breakdown calls (dossiers) + status history
CREATE TABLE breakdown_calls (
    id INT NOT NULL AUTO_INCREMENT,
    dossier_number VARCHAR(20) NOT NULL,
    customer_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    membership_id INT NOT NULL,
    technician_id INT NULL,
    region_id INT NOT NULL,
    status ENUM('open','accepted','en_route','arrived','completed','cancelled') NOT NULL DEFAULT 'open',
    location_address VARCHAR(255) NOT NULL,
    location_lat DECIMAL(9,6) NULL,
    location_lng DECIMAL(9,6) NULL,
    problem_description TEXT NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    contact_email VARCHAR(100) NOT NULL,
    call_number_in_year INT NOT NULL,
    is_extra_paid TINYINT(1) NOT NULL DEFAULT 0,
    warning_acknowledged TINYINT(1) NOT NULL DEFAULT 0,
    customer_fee_excl_vat DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    technician_payout DECIMAL(10,2) NULL,
    resolution_notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at DATETIME NULL,
    en_route_at DATETIME NULL,
    arrived_at DATETIME NULL,
    completed_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_calls_dossier (dossier_number),
    KEY idx_calls_customer (customer_id),
    KEY idx_calls_vehicle (vehicle_id),
    KEY idx_calls_membership (membership_id),
    KEY idx_calls_technician (technician_id),
    KEY idx_calls_region_status (region_id, status),
    CONSTRAINT fk_calls_customer FOREIGN KEY (customer_id) REFERENCES customers (user_id),
    CONSTRAINT fk_calls_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles (id),
    CONSTRAINT fk_calls_membership FOREIGN KEY (membership_id) REFERENCES memberships (id),
    CONSTRAINT fk_calls_technician FOREIGN KEY (technician_id) REFERENCES technicians (user_id),
    CONSTRAINT fk_calls_region FOREIGN KEY (region_id) REFERENCES regions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE call_status_history (
    id INT NOT NULL AUTO_INCREMENT,
    call_id INT NOT NULL,
    status ENUM('open','accepted','en_route','arrived','completed','cancelled') NOT NULL,
    changed_by INT NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_call (call_id),
    KEY idx_history_user (changed_by),
    CONSTRAINT fk_history_call FOREIGN KEY (call_id) REFERENCES breakdown_calls (id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 9. Payments: simulated (Stripe-style), for memberships and extra calls (4th+ call = €80)
CREATE TABLE payments (
    id INT NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    membership_id INT NULL,
    call_id INT NULL,
    type ENUM('membership','extra_call') NOT NULL,
    amount_excl_vat DECIMAL(10,2) NOT NULL,
    vat_amount DECIMAL(10,2) NOT NULL,
    amount_incl_vat DECIMAL(10,2) NOT NULL,
    status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    simulated_reference VARCHAR(50) NULL,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_customer (customer_id),
    KEY idx_payments_membership (membership_id),
    KEY idx_payments_call (call_id),
    CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id) REFERENCES customers (user_id),
    CONSTRAINT fk_payments_membership FOREIGN KEY (membership_id) REFERENCES memberships (id),
    CONSTRAINT fk_payments_call FOREIGN KEY (call_id) REFERENCES breakdown_calls (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 10. Seed data matching the existing test calls (users 1 admin, 2-6 technicians, 7-18 customers)
INSERT INTO users (id, role, username, email, password_hash, first_name, last_name, phone) VALUES
(1,'admin','admin','admin@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Admin','Pechverhelping','0470 00 00 01'),
(2,'technician','jan.peeters','jan.peeters@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Jan','Peeters','0472 22 22 02'),
(3,'technician','sofie.janssens','sofie.janssens@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Sofie','Janssens','0472 22 22 03'),
(4,'technician','pieter.maes','pieter.maes@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Pieter','Maes','0472 22 22 04'),
(5,'technician','an.willems','an.willems@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','An','Willems','0472 22 22 05'),
(6,'technician','koen.claes','koen.claes@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Koen','Claes','0472 22 22 06'),
(7,'customer','emma.desmet','emma.desmet@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Emma','De Smet','0471 11 11 07'),
(8,'customer','lars.mertens','lars.mertens@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Lars','Mertens','0471 11 11 08'),
(9,'customer','noor.wouters','noor.wouters@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Noor','Wouters','0471 11 11 09'),
(10,'customer','milan.goossens','milan.goossens@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Milan','Goossens','0471 11 11 10'),
(11,'customer','julie.hermans','julie.hermans@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Julie','Hermans','0471 11 11 11'),
(12,'customer','thomas.dubois','thomas.dubois@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Thomas','Dubois','0471 11 11 12'),
(13,'customer','lotte.aerts','lotte.aerts@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Lotte','Aerts','0471 11 11 13'),
(14,'customer','bram.lambert','bram.lambert@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Bram','Lambert','0471 11 11 14'),
(15,'customer','sara.vermeulen','sara.vermeulen@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Sara','Vermeulen','0471 11 11 15'),
(16,'customer','wout.smets','wout.smets@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Wout','Smets','0471 11 11 16'),
(17,'customer','fien.claessens','fien.claessens@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Fien','Claessens','0471 11 11 17'),
(18,'customer','arne.pauwels','arne.pauwels@example.com','$2y$12$bV.5A3QpgdqIsYXsdG3RJOhcap4oU2TYBFrq/FcA/3yyRDmTXfkG2','Arne','Pauwels','0471 11 11 18');

INSERT INTO customers (user_id, billing_street, billing_number, billing_postal_code, billing_city, billing_country) VALUES
(7,'Meir','12','2000','Antwerpen','België'),
(8,'Veldstraat','45','9000','Gent','België'),
(9,'Lemonnierlaan','14','1000','Brussel','België'),
(10,'Bondgenotenlaan','21','3000','Leuven','België'),
(11,'Steenstraat','33','8000','Brugge','België'),
(12,'Groenplaats','1','2000','Antwerpen','België'),
(13,'Korenmarkt','17','9000','Gent','België'),
(14,'Lemonnierlaan','14','1000','Brussel','België'),
(15,'Naamsestraat','80','3000','Leuven','België'),
(16,'Langestraat','25','8000','Brugge','België'),
(17,'Mechelsesteenweg','100','2018','Antwerpen','België'),
(18,'Brusselsesteenweg','7','9050','Gent','België');

INSERT INTO regions (id, name) VALUES
(1,'Antwerpen'),(2,'Gent'),(3,'Brussel'),(4,'Leuven'),(5,'Brugge');

INSERT INTO region_postal_codes (postal_code, region_id) VALUES
('2000',1),('2018',1),('2020',1),('2030',1),('2040',1),('2050',1),('2060',1),('2100',1),('2140',1),('2600',1),
('9000',2),('9030',2),('9031',2),('9032',2),('9040',2),('9041',2),('9042',2),('9050',2),('9051',2),('9052',2),
('1000',3),('1020',3),('1030',3),('1040',3),('1050',3),('1060',3),('1070',3),('1080',3),('1090',3),('1120',3),
('3000',4),('3001',4),('3010',4),('3012',4),('3018',4),
('8000',5),('8200',5),('8310',5),('8380',5);

INSERT INTO technicians (user_id, region_id) VALUES
(2,1),(3,2),(4,3),(5,4),(6,5);

INSERT INTO vehicles (id, customer_id, license_plate, brand, model, build_year, color) VALUES
(1,7,'1-ABC-101','Volkswagen','Golf',2018,'grijs'),
(2,7,'1-ABC-102','Toyota','Yaris',2021,'rood'),
(3,8,'1-DEF-201','Peugeot','208',2019,'wit'),
(4,8,'1-DEF-202','Renault','Clio',2016,'blauw'),
(5,9,'1-GHI-301','BMW','118i',2020,'zwart'),
(6,9,'1-GHI-302','Fiat','500',2015,'wit'),
(7,10,'1-JKL-401','Audi','A3',2019,'zilver'),
(8,10,'1-JKL-402','Skoda','Fabia',2017,'groen'),
(9,11,'1-MNO-501','Opel','Corsa',2014,'rood'),
(10,11,'1-MNO-502','Kia','Picanto',2022,'geel'),
(11,12,'1-PQR-601','Mercedes','A180',2018,'zwart'),
(12,12,'1-PQR-602','Citroën','C3',2020,'wit'),
(13,13,'1-STU-701','Ford','Fiesta',2016,'blauw'),
(14,14,'1-VWX-801','Hyundai','i20',2019,'grijs'),
(15,15,'1-YZA-901','Tesla','Model 3',2023,'wit'),
(16,16,'2-BCD-111','Dacia','Sandero',2021,'oranje'),
(17,17,'2-EFG-222','Volvo','XC40',2022,'zwart'),
(18,18,'2-HIJ-333','Nissan','Micra',2017,'rood');

-- 1st vehicle €200, extra vehicles 15% discount = €170
INSERT INTO memberships (id, customer_id, vehicle_id, start_date, end_date, base_price_excl_vat, discount_percent, price_excl_vat, status) VALUES
(1,7,1,'2026-01-10','2027-01-09',200.00,0.00,200.00,'active'),
(2,7,2,'2026-09-01','2027-08-31',200.00,15.00,170.00,'active'),
(3,8,3,'2026-02-01','2027-01-31',200.00,0.00,200.00,'active'),
(4,8,4,'2026-02-01','2027-01-31',200.00,15.00,170.00,'active'),
(5,9,5,'2026-03-15','2027-03-14',200.00,0.00,200.00,'active'),
(6,9,6,'2026-03-15','2027-03-14',200.00,15.00,170.00,'active'),
(7,10,7,'2026-04-01','2027-03-31',200.00,0.00,200.00,'active'),
(8,10,8,'2026-04-01','2027-03-31',200.00,15.00,170.00,'active'),
(9,11,9,'2026-05-01','2027-04-30',200.00,0.00,200.00,'active'),
(10,11,10,'2026-05-01','2027-04-30',200.00,15.00,170.00,'active'),
(11,12,11,'2026-06-01','2027-05-31',200.00,0.00,200.00,'active'),
(12,12,12,'2026-06-01','2027-05-31',200.00,15.00,170.00,'active'),
(13,13,13,'2026-07-01','2027-06-30',200.00,0.00,200.00,'active'),
(14,14,14,'2026-08-01','2027-07-31',200.00,0.00,200.00,'active'),
(15,15,15,'2026-11-20','2027-11-19',200.00,0.00,200.00,'active'),
(16,16,16,'2026-09-01','2027-08-31',200.00,0.00,200.00,'active'),
(17,17,17,'2026-09-15','2027-09-14',200.00,0.00,200.00,'active'),
(18,18,18,'2026-10-01','2027-09-30',200.00,0.00,200.00,'active');

-- Test calls (dossiers) and their status history
INSERT INTO breakdown_calls (id, dossier_number, customer_id, vehicle_id, membership_id, technician_id, region_id, status, location_address, location_lat, location_lng, problem_description, contact_phone, contact_email, call_number_in_year, is_extra_paid, warning_acknowledged, customer_fee_excl_vat, technician_payout, resolution_notes, created_at, accepted_at, en_route_at, arrived_at, completed_at) VALUES
(1,'PV-2026-0001',7,1,1,2,1,'completed','Meir 12, 2000 Antwerpen',51.218600,4.409000,'Auto start niet, lege batterij','0471 11 11 07','emma.desmet@example.com',1,0,0,0.00,100.00,'Batterij herladen met booster','2026-03-05 09:10:00','2026-03-05 09:15:00','2026-03-05 09:16:00','2026-03-05 09:40:00','2026-03-05 10:25:00'),
(2,'PV-2026-0002',7,1,1,2,1,'completed','Groenplaats 1, 2000 Antwerpen',51.221100,4.399700,'Lekke band','0471 11 11 07','emma.desmet@example.com',2,0,0,0.00,100.00,'Reservewiel gemonteerd','2026-05-18 17:30:00','2026-05-18 17:34:00','2026-05-18 17:35:00','2026-05-18 17:58:00','2026-05-18 18:30:00'),
(3,'PV-2026-0003',7,1,1,2,1,'completed','Meir 12, 2000 Antwerpen',51.218600,4.409000,'Motor slaat af tijdens het rijden','0471 11 11 07','emma.desmet@example.com',3,0,0,0.00,100.00,'Brandstoffilter vervangen ter plaatse','2026-08-02 08:05:00','2026-08-02 08:10:00','2026-08-02 08:11:00','2026-08-02 08:35:00','2026-08-02 09:20:00'),
(4,'PV-2026-0004',7,1,1,2,1,'completed','Meir 12, 2000 Antwerpen',51.218600,4.409000,'Sleutel opgesloten in de wagen','0471 11 11 07','emma.desmet@example.com',4,1,1,80.00,100.00,'Wagen geopend, geen schade','2026-10-10 08:50:00','2026-10-10 08:55:00','2026-10-10 08:56:00','2026-10-10 09:20:00','2026-10-10 10:05:00'),
(5,'PV-2026-0005',8,3,3,3,2,'completed','Veldstraat 45, 9000 Gent',51.053600,3.722600,'Oververhitte motor','0471 11 11 08','lars.mertens@example.com',1,0,0,0.00,100.00,'Koelvloeistof bijgevuld','2026-06-14 12:20:00','2026-06-14 12:25:00','2026-06-14 12:26:00','2026-06-14 12:50:00','2026-06-14 13:30:00'),
(6,'PV-2026-0006',9,5,5,4,3,'completed','Lemonnierlaan 14, 1000 Brussel',50.842000,4.346500,'Accu leeg na koude nacht','0471 11 11 09','noor.wouters@example.com',1,0,0,0.00,100.00,'Gestart met startkabels','2026-07-21 07:40:00','2026-07-21 07:44:00','2026-07-21 07:45:00','2026-07-21 08:05:00','2026-07-21 08:40:00'),
(7,'PV-2026-0007',10,7,7,5,4,'completed','Bondgenotenlaan 21, 3000 Leuven',50.878900,4.701100,'Lekke band op parking','0471 11 11 10','milan.goossens@example.com',1,0,0,0.00,100.00,'Wiel vervangen door reservewiel','2026-08-30 15:10:00','2026-08-30 15:14:00','2026-08-30 15:15:00','2026-08-30 15:40:00','2026-08-30 16:10:00'),
(8,'PV-2026-0008',11,9,9,6,5,'completed','Steenstraat 33, 8000 Brugge',51.209300,3.224700,'Wagen wil niet starten','0471 11 11 11','julie.hermans@example.com',1,0,0,0.00,100.00,'Startmotor tijdelijk hersteld','2026-09-12 10:00:00','2026-09-12 10:05:00','2026-09-12 10:06:00','2026-09-12 10:30:00','2026-09-12 11:15:00'),
(9,'PV-2026-0009',12,11,11,2,1,'completed','Groenplaats 1, 2000 Antwerpen',51.221100,4.399700,'Versnellingsbak blokkeert','0471 11 11 12','thomas.dubois@example.com',1,0,0,0.00,100.00,'Wagen gesleept naar garage','2026-09-25 18:15:00','2026-09-25 18:20:00','2026-09-25 18:21:00','2026-09-25 18:50:00','2026-09-25 19:40:00'),
(10,'PV-2026-0010',13,13,13,3,2,'completed','Korenmarkt 17, 9000 Gent',51.054800,3.720900,'Lege brandstoftank','0471 11 11 13','lotte.aerts@example.com',1,0,0,0.00,100.00,'Jerrycan brandstof gebracht','2026-10-02 19:00:00','2026-10-02 19:04:00','2026-10-02 19:05:00','2026-10-02 19:25:00','2026-10-02 19:45:00'),
(11,'PV-2026-0011',14,14,14,NULL,3,'cancelled','Lemonnierlaan 14, 1000 Brussel',50.842000,4.346500,'Auto start niet','0471 11 11 14','bram.lambert@example.com',1,0,0,0.00,NULL,NULL,'2026-10-05 11:00:00',NULL,NULL,NULL,NULL),
(12,'PV-2026-0012',16,16,16,6,5,'arrived','Langestraat 25, 8000 Brugge',51.215000,3.229000,'Lekke band','0471 11 11 16','wout.smets@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 13:40:00','2026-10-18 13:42:00','2026-10-18 13:43:00','2026-10-18 14:05:00',NULL),
(13,'PV-2026-0013',17,17,17,2,1,'en_route','Mechelsesteenweg 100, 2018 Antwerpen',51.205800,4.413200,'Waarschuwingslampje motor brandt','0471 11 11 17','fien.claessens@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 14:10:00','2026-10-18 14:12:00','2026-10-18 14:13:00',NULL,NULL),
(14,'PV-2026-0014',18,18,18,3,2,'accepted','Brusselsesteenweg 7, 9050 Gent',51.032000,3.760000,'Accu leeg','0471 11 11 18','arne.pauwels@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 14:30:00','2026-10-18 14:33:00',NULL,NULL,NULL),
(15,'PV-2026-0015',8,4,4,NULL,2,'open','Veldstraat 45, 9000 Gent',51.053600,3.722600,'Lekke band','0471 11 11 08','lars.mertens@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 15:20:00',NULL,NULL,NULL,NULL),
(16,'PV-2026-0016',9,6,6,NULL,3,'open','Lemonnierlaan 14, 1000 Brussel',50.842000,4.346500,'Motor start niet','0471 11 11 09','noor.wouters@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 15:35:00',NULL,NULL,NULL,NULL),
(17,'PV-2026-0017',12,12,12,NULL,1,'open','Groenplaats 1, 2000 Antwerpen',51.221100,4.399700,'Sleutel verloren','0471 11 11 12','thomas.dubois@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 15:50:00',NULL,NULL,NULL,NULL),
(18,'PV-2026-0018',7,2,2,NULL,1,'open','Meir 12, 2000 Antwerpen',51.218600,4.409000,'Lege batterij','0471 11 11 07','emma.desmet@example.com',1,0,0,0.00,NULL,NULL,'2026-10-18 15:58:00',NULL,NULL,NULL,NULL);

INSERT INTO call_status_history (id, call_id, status, changed_by, changed_at) VALUES
(19,4,'open',7,'2026-10-10 08:50:00'),
(20,4,'accepted',2,'2026-10-10 08:55:00'),
(21,4,'en_route',2,'2026-10-10 08:56:00'),
(22,4,'arrived',2,'2026-10-10 09:20:00'),
(23,4,'completed',2,'2026-10-10 10:05:00'),
(24,11,'open',14,'2026-10-05 11:00:00'),
(25,11,'cancelled',14,'2026-10-05 11:08:00'),
(26,12,'open',16,'2026-10-18 13:40:00'),
(27,12,'accepted',6,'2026-10-18 13:42:00'),
(28,12,'en_route',6,'2026-10-18 13:43:00'),
(29,12,'arrived',6,'2026-10-18 14:05:00'),
(30,13,'open',17,'2026-10-18 14:10:00'),
(31,13,'accepted',2,'2026-10-18 14:12:00'),
(32,13,'en_route',2,'2026-10-18 14:13:00'),
(33,14,'open',18,'2026-10-18 14:30:00'),
(34,14,'accepted',3,'2026-10-18 14:33:00'),
(35,15,'open',8,'2026-10-18 15:20:00'),
(36,16,'open',9,'2026-10-18 15:35:00');

-- Simulated payments: every membership + the extra €80 for Emma's 4th call (call 4)
INSERT INTO payments (customer_id, membership_id, call_id, type, amount_excl_vat, vat_amount, amount_incl_vat, status, simulated_reference, paid_at)
SELECT m.customer_id, m.id, NULL, 'membership', m.price_excl_vat,
       ROUND(m.price_excl_vat * m.vat_percent / 100, 2),
       ROUND(m.price_excl_vat * (1 + m.vat_percent / 100), 2),
       'paid', CONCAT('SIM-MEM-', LPAD(m.id, 4, '0')), CONCAT(m.start_date, ' 09:00:00')
FROM memberships m;

INSERT INTO payments (customer_id, membership_id, call_id, type, amount_excl_vat, vat_amount, amount_incl_vat, status, simulated_reference, paid_at) VALUES
(7, 1, 4, 'extra_call', 80.00, 16.80, 96.80, 'paid', 'SIM-CALL-0004', '2026-10-10 08:51:00');


SET FOREIGN_KEY_CHECKS = 1;
