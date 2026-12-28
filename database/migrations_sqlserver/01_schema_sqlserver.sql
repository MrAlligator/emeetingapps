-- ============================================================================
-- SQL Server 2025 DDL Schema for E-Meeting System
-- Database: emeeting_db
-- ============================================================================

IF NOT EXISTS (SELECT name FROM sys.databases WHERE name = N'emeeting_db')
BEGIN
    CREATE DATABASE emeeting_db;
END
GO

USE emeeting_db;
GO

-- 1. Table: branches (Master Cabang)
IF OBJECT_ID(N'dbo.branches', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.branches (
        id INT IDENTITY(1,1) NOT NULL,
        name NVARCHAR(100) NOT NULL,
        code NVARCHAR(20) NOT NULL,
        city NVARCHAR(50) NULL,
        address NVARCHAR(MAX) NULL,
        is_active BIT NOT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_branches PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 2. Table: departments (Master Divisi / Departemen)
IF OBJECT_ID(N'dbo.departments', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.departments (
        id INT IDENTITY(1,1) NOT NULL,
        code NVARCHAR(20) NOT NULL,
        name NVARCHAR(100) NOT NULL,
        description NVARCHAR(MAX) NULL,
        is_active BIT NOT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_departments PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 3. Table: positions (Master Jabatan)
IF OBJECT_ID(N'dbo.positions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.positions (
        id INT IDENTITY(1,1) NOT NULL,
        name NVARCHAR(100) NOT NULL,
        level INT NOT NULL DEFAULT 1,
        description NVARCHAR(MAX) NULL,
        is_active BIT NOT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_positions PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 4. Table: user_role (Peran Pengguna)
IF OBJECT_ID(N'dbo.user_role', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.user_role (
        id INT NOT NULL,
        role NVARCHAR(255) NOT NULL,
        name NVARCHAR(255) NULL,
        CONSTRAINT PK_user_role PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 5. Table: menus (Menu Navigasi Sistem)
IF OBJECT_ID(N'dbo.menus', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.menus (
        id INT NOT NULL,
        code NVARCHAR(255) NULL,
        name NVARCHAR(255) NULL,
        text_key NVARCHAR(255) NULL,
        is_active BIT NOT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        parentid INT NOT NULL DEFAULT 0,
        routes NVARCHAR(255) NULL,
        icon NVARCHAR(255) NULL,
        CONSTRAINT PK_menus PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 6. Table: system_settings
IF OBJECT_ID(N'dbo.system_settings', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.system_settings (
        id INT IDENTITY(1,1) NOT NULL,
        setting_key NVARCHAR(50) NOT NULL,
        setting_value NVARCHAR(MAX) NOT NULL,
        description NVARCHAR(MAX) NULL,
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_system_settings PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_system_settings_key UNIQUE (setting_key)
    );
END
GO

-- 7. Table: app_translations (Kamus Multi-Bahasa)
IF OBJECT_ID(N'dbo.app_translations', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.app_translations (
        trans_id INT IDENTITY(1,1) NOT NULL,
        text_key NVARCHAR(100) NOT NULL,
        category NVARCHAR(50) NULL DEFAULT N'general',
        id NVARCHAR(MAX) NULL,
        en NVARCHAR(MAX) NULL,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_app_translations PRIMARY KEY CLUSTERED (trans_id ASC),
        CONSTRAINT UQ_app_translations_key UNIQUE (text_key)
    );
END
GO

-- 8. Table: users (Akun Pengguna)
IF OBJECT_ID(N'dbo.users', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.users (
        id INT IDENTITY(1,1) NOT NULL,
        username NVARCHAR(50) NOT NULL,
        email NVARCHAR(100) NOT NULL,
        password_hash NVARCHAR(255) NOT NULL,
        full_name NVARCHAR(100) NOT NULL,
        department NVARCHAR(100) NULL,
        role INT NOT NULL DEFAULT 2,
        is_active BIT NOT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        department_id INT NULL,
        position_id INT NULL,
        employee_id NVARCHAR(30) NULL,
        phone NVARCHAR(25) NULL,
        branch_id INT NULL,
        avatar NVARCHAR(255) NULL,
        bio NVARCHAR(MAX) NULL,
        last_login_at DATETIME2 NULL,
        CONSTRAINT PK_users PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_users_username UNIQUE (username),
        CONSTRAINT UQ_users_email UNIQUE (email)
    );
END
GO

-- Database lama: role bawaan 3 (Admin HR) diganti 2 (Employee)
DECLARE @role_default SYSNAME, @sql NVARCHAR(MAX);
SELECT @role_default = dc.name
FROM sys.default_constraints dc
JOIN sys.columns c ON c.object_id = dc.parent_object_id AND c.column_id = dc.parent_column_id
WHERE dc.parent_object_id = OBJECT_ID(N'dbo.users') AND c.name = N'role' AND dc.definition = N'((3))';
IF @role_default IS NOT NULL
BEGIN
    SET @sql = N'ALTER TABLE dbo.users DROP CONSTRAINT ' + QUOTENAME(@role_default) + N'; ALTER TABLE dbo.users ADD DEFAULT 2 FOR role;';
    EXEC sp_executesql @sql;
END
GO

-- 9. Table: rooms (Ruang Rapat)
IF OBJECT_ID(N'dbo.rooms', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.rooms (
        id INT IDENTITY(1,1) NOT NULL,
        name NVARCHAR(100) NOT NULL,
        code NVARCHAR(20) NOT NULL,
        floor NVARCHAR(20) NOT NULL,
        capacity INT NOT NULL DEFAULT 4,
        description NVARCHAR(MAX) NULL,
        color_code NVARCHAR(7) NULL DEFAULT N'#0d6efd',
        is_active BIT NOT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        branch_id INT NULL,
        CONSTRAINT PK_rooms PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_rooms_code UNIQUE (code)
    );
END
GO

-- 10. Table: user_access (Matriks Hak Akses RBAC)
IF OBJECT_ID(N'dbo.user_access', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.user_access (
        id INT NOT NULL,
        roles INT NULL DEFAULT 1,
        menu_id INT NULL,
        created_by INT NULL,
        [create] BIT NULL DEFAULT 0,
        [read] BIT NULL DEFAULT 0,
        [update] BIT NULL DEFAULT 0,
        [delete] BIT NULL DEFAULT 0,
        [print] BIT NULL DEFAULT 0,
        CONSTRAINT PK_user_access PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 11. Table: room_facilities (Fasilitas Ruangan)
IF OBJECT_ID(N'dbo.room_facilities', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.room_facilities (
        id INT IDENTITY(1,1) NOT NULL,
        room_id INT NOT NULL,
        facility_name NVARCHAR(100) NOT NULL,
        quantity INT NULL DEFAULT 1,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_room_facilities PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 12. Table: api_tokens (Token REST API Mobile)
IF OBJECT_ID(N'dbo.api_tokens', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.api_tokens (
        id INT IDENTITY(1,1) NOT NULL,
        user_id INT NOT NULL,
        token_hash NVARCHAR(64) NOT NULL,
        device_name NVARCHAR(100) NULL,
        expires_at DATETIME2 NOT NULL,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        last_used_at DATETIME2 NULL,
        CONSTRAINT PK_api_tokens PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 13. Table: user_notifications (Notifikasi Pengguna)
IF OBJECT_ID(N'dbo.user_notifications', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.user_notifications (
        id INT IDENTITY(1,1) NOT NULL,
        user_id INT NOT NULL,
        type NVARCHAR(50) NOT NULL,
        title NVARCHAR(255) NOT NULL,
        message NVARCHAR(MAX) NULL,
        reference_id INT NULL,
        action_url NVARCHAR(255) NULL,
        is_read BIT NULL DEFAULT 0,
        read_at DATETIME2 NULL,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        metadata NVARCHAR(MAX) NULL,
        CONSTRAINT PK_user_notifications PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 14. Table: bookings (Jadwal Rapat)
IF OBJECT_ID(N'dbo.bookings', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.bookings (
        id INT IDENTITY(1,1) NOT NULL,
        booking_code NVARCHAR(30) NOT NULL,
        room_id INT NOT NULL,
        user_id INT NOT NULL,
        title NVARCHAR(150) NOT NULL,
        agenda NVARCHAR(MAX) NULL,
        meeting_date DATE NOT NULL,
        start_time TIME(0) NOT NULL,
        end_time TIME(0) NOT NULL,
        status NVARCHAR(20) NOT NULL DEFAULT N'confirmed',
        cancelled_at DATETIME2 NULL,
        cancel_reason NVARCHAR(MAX) NULL,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        notulensi NVARCHAR(MAX) NULL,
        notulensi_submitted_at DATETIME2 NULL,
        notulensi_submitted_by INT NULL,
        things_to_bring NVARCHAR(MAX) NULL,
        attachment_file NVARCHAR(255) NULL,
        attachment_name NVARCHAR(255) NULL,
        recurrence_group_id NVARCHAR(36) NULL,
        recurrence_rule NVARCHAR(30) NULL,
        checked_in_at DATETIME2 NULL,
        checked_in_by INT NULL,
        CONSTRAINT PK_bookings PRIMARY KEY CLUSTERED (id ASC),
        CONSTRAINT UQ_bookings_code UNIQUE (booking_code)
    );
END
IF COL_LENGTH(N'dbo.bookings', N'recurrence_group_id') IS NULL
    ALTER TABLE dbo.bookings ADD recurrence_group_id NVARCHAR(36) NULL;
IF COL_LENGTH(N'dbo.bookings', N'recurrence_rule') IS NULL
    ALTER TABLE dbo.bookings ADD recurrence_rule NVARCHAR(30) NULL;
IF COL_LENGTH(N'dbo.bookings', N'checked_in_at') IS NULL
    ALTER TABLE dbo.bookings ADD checked_in_at DATETIME2 NULL;
IF COL_LENGTH(N'dbo.bookings', N'checked_in_by') IS NULL
    ALTER TABLE dbo.bookings ADD checked_in_by INT NULL;
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_bookings_recurrence_group' AND object_id = OBJECT_ID(N'dbo.bookings'))
    CREATE NONCLUSTERED INDEX IX_bookings_recurrence_group ON dbo.bookings (recurrence_group_id) WHERE recurrence_group_id IS NOT NULL;
GO

-- 15. Table: booking_participants (Peserta Rapat)
IF OBJECT_ID(N'dbo.booking_participants', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.booking_participants (
        id INT IDENTITY(1,1) NOT NULL,
        booking_id INT NOT NULL,
        user_id INT NOT NULL,
        status NVARCHAR(20) NOT NULL DEFAULT N'invited',
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_booking_participants PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO

-- 16. Table: meeting_tasks (Action Items / Tugas Rapat)
IF OBJECT_ID(N'dbo.meeting_tasks', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.meeting_tasks (
        id INT IDENTITY(1,1) NOT NULL,
        booking_id INT NOT NULL,
        assigned_to INT NOT NULL,
        title NVARCHAR(255) NOT NULL,
        description NVARCHAR(MAX) NULL,
        due_date DATE NULL,
        status NVARCHAR(20) NOT NULL DEFAULT N'pending',
        created_by INT NOT NULL,
        completed_at DATETIME2 NULL,
        created_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        updated_at DATETIME2 NULL DEFAULT SYSDATETIME(),
        CONSTRAINT PK_meeting_tasks PRIMARY KEY CLUSTERED (id ASC)
    );
END
GO
