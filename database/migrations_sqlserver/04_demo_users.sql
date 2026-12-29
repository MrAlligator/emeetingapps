-- DEMO ONLY. The passwords below are public (see README). Never run this on a real installation.
USE emeeting_db;
GO
IF NOT EXISTS (SELECT 1 FROM dbo.users WHERE username = N'admin') INSERT INTO dbo.users (username, email, password_hash, full_name, department, role, is_active, department_id, position_id, employee_id, phone, branch_id) VALUES (N'admin', N'admin@demo.local', N'$2y$12$mTuezSRScBueymRndzzlduFei01NWva2dDEoqOr3zKbvOyqPtktaC', N'Demo Superadmin', N'Information Technology', 1, 1, 1, 1, N'EMP-001', N'081200000001', 1);
IF NOT EXISTS (SELECT 1 FROM dbo.users WHERE username = N'hrga') INSERT INTO dbo.users (username, email, password_hash, full_name, department, role, is_active, department_id, position_id, employee_id, phone, branch_id) VALUES (N'hrga', N'hrga@demo.local', N'$2y$12$wML6qbl14SF7aE3KTi1Iiemg0qutmo5AfQSC.lCiDdZX35w9la.bu', N'Demo Admin HRGA', N'Information Technology', 3, 1, 1, 1, N'EMP-003', N'081200000003', 1);
IF NOT EXISTS (SELECT 1 FROM dbo.users WHERE username = N'employee') INSERT INTO dbo.users (username, email, password_hash, full_name, department, role, is_active, department_id, position_id, employee_id, phone, branch_id) VALUES (N'employee', N'employee@demo.local', N'$2y$12$wML6qbl14SF7aE3KTi1Iiemg0qutmo5AfQSC.lCiDdZX35w9la.bu', N'Demo Employee', N'Information Technology', 2, 1, 1, 1, N'EMP-002', N'081200000002', 1);
GO
