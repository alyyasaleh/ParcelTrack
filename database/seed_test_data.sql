-- database/seed_test_data.sql  (FAKE data only - policy P4: no real recipient data in testing)
-- All test accounts use the password: Test#Pass12345
-- Run after schema.sql:  mysql -u root -p parceltrack < database/seed_test_data.sql
-- Delivered/Failed parcels here have no photo; make real proofs by testing the upload page.

INSERT INTO users (user_id, full_name, username, password_hash, role, is_active) VALUES
(1, 'Test Admin', 'admin1', '$2y$12$Q1ch5ZT7uLOOTBOGPV2b9O9QhRPcmzRDdVJk6bW0UAzX/tLQyzi6i', 'admin', 1),
(2, 'Test Seller One', 'seller1', '$2y$12$g3VUQB4jEKbz4QlXFtnA7uatuSZ5NKAItYzHhCvk5ikke1A2Qa6b6', 'seller', 1),
(3, 'Test Seller Two', 'seller2', '$2y$12$IPD.vu07h4DV1.gD8lDi/OyIcFTcDhHhwKGulE1PoqeTnHxlY6EcG', 'seller', 1),
(4, 'Test Rider One', 'rider1', '$2y$12$tTKAj6O/TKfqcp5N2ulZXu9pV6bOp9aciGRbSPyXoy1WKGHD4CwZ.', 'rider', 1),
(5, 'Test Rider Two', 'rider2', '$2y$12$tQHVrK7oFOArgzwAKV0U1u5vM1jTTRYD26UUMiNtXehvU7sHYKE9i', 'rider', 1),
(6, 'Test Rider Left', 'rider_left', '$2y$12$CAJOcY9Xt4/gVvu6QIQPTu4wdxVc1coNc9x2rjXDEKa.ns60honia', 'rider', 0);

INSERT INTO parcels (parcel_id, tracking_number, seller_id, rider_id, recipient_name, recipient_phone, recipient_address, weight_kg, current_status) VALUES
(1, 'PT37135CDA42484222C56B', 2, NULL, 'Test Recipient 01', '0120000001', '1 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 0.85, 'Registered'),
(2, 'PT734014D8F2317882C1C0', 2, NULL, 'Test Recipient 02', '0120000002', '2 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 1.20, 'Registered'),
(3, 'PT42007EAD3E5AC9B6547F', 2, 4, 'Test Recipient 03', '0120000003', '3 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 1.55, 'Assigned'),
(4, 'PTBF10F697F23E31ACDA12', 2, 4, 'Test Recipient 04', '0120000004', '4 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 1.90, 'Out for Delivery'),
(5, 'PT4D3F97D0B718ACC3C791', 2, 4, 'Test Recipient 05', '0120000005', '5 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 2.25, 'Delivered'),
(6, 'PTF28D69D7B293A9D689D4', 3, NULL, 'Test Recipient 06', '0120000006', '6 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 2.60, 'Registered'),
(7, 'PT7EAB751AD9AB24EF3DA3', 3, 5, 'Test Recipient 07', '0120000007', '7 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 2.95, 'Assigned'),
(8, 'PT0DC1FFE270F42330F881', 3, 5, 'Test Recipient 08', '0120000008', '8 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 3.30, 'Out for Delivery'),
(9, 'PT444A7534A897744B54ED', 3, 5, 'Test Recipient 09', '0120000009', '9 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 3.65, 'Failed'),
(10, 'PT60B97E2F1AF8EBB4F1BA', 3, 5, 'Test Recipient 10', '0120000010', '10 Jalan Ujian, Taman Contoh, 00000 Bandar Palsu', 4.00, 'Delivered');

INSERT INTO parcel_status_history (parcel_id, status, changed_by, changed_at) VALUES
(1, 'Registered', 2, '2026-11-10 09:00:00'),
(2, 'Registered', 2, '2026-11-10 09:00:00'),
(3, 'Registered', 2, '2026-11-10 09:00:00'),
(3, 'Assigned', 1, '2026-11-10 10:00:00'),
(4, 'Registered', 2, '2026-11-10 09:00:00'),
(4, 'Assigned', 1, '2026-11-10 10:00:00'),
(4, 'Out for Delivery', 4, '2026-11-10 11:00:00'),
(5, 'Registered', 2, '2026-11-10 09:00:00'),
(5, 'Assigned', 1, '2026-11-10 10:00:00'),
(5, 'Out for Delivery', 4, '2026-11-10 11:00:00'),
(5, 'Delivered', 4, '2026-11-10 12:00:00'),
(6, 'Registered', 3, '2026-11-10 09:00:00'),
(7, 'Registered', 3, '2026-11-10 09:00:00'),
(7, 'Assigned', 1, '2026-11-10 10:00:00'),
(8, 'Registered', 3, '2026-11-10 09:00:00'),
(8, 'Assigned', 1, '2026-11-10 10:00:00'),
(8, 'Out for Delivery', 5, '2026-11-10 11:00:00'),
(9, 'Registered', 3, '2026-11-10 09:00:00'),
(9, 'Assigned', 1, '2026-11-10 10:00:00'),
(9, 'Out for Delivery', 5, '2026-11-10 11:00:00'),
(9, 'Failed', 5, '2026-11-10 12:00:00'),
(10, 'Registered', 3, '2026-11-10 09:00:00'),
(10, 'Assigned', 1, '2026-11-10 10:00:00'),
(10, 'Out for Delivery', 5, '2026-11-10 11:00:00'),
(10, 'Delivered', 5, '2026-11-10 12:00:00');
