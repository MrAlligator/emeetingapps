-- ============================================================================
-- Index untuk query yang sering dipakai. Aman dijalankan ulang pada database lama.
-- ============================================================================
USE emeeting_db;
GO

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_bookings_room_date' AND object_id = OBJECT_ID(N'dbo.bookings'))
    CREATE NONCLUSTERED INDEX IX_bookings_room_date ON dbo.bookings (room_id, meeting_date) INCLUDE (start_time, end_time, status);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_bookings_date' AND object_id = OBJECT_ID(N'dbo.bookings'))
    CREATE NONCLUSTERED INDEX IX_bookings_date ON dbo.bookings (meeting_date, status) INCLUDE (room_id, start_time, end_time);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_bookings_user' AND object_id = OBJECT_ID(N'dbo.bookings'))
    CREATE NONCLUSTERED INDEX IX_bookings_user ON dbo.bookings (user_id, meeting_date);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_booking_participants_booking' AND object_id = OBJECT_ID(N'dbo.booking_participants'))
    CREATE NONCLUSTERED INDEX IX_booking_participants_booking ON dbo.booking_participants (booking_id, user_id);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_booking_participants_user' AND object_id = OBJECT_ID(N'dbo.booking_participants'))
    CREATE NONCLUSTERED INDEX IX_booking_participants_user ON dbo.booking_participants (user_id, booking_id);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_user_notifications_user' AND object_id = OBJECT_ID(N'dbo.user_notifications'))
    CREATE NONCLUSTERED INDEX IX_user_notifications_user ON dbo.user_notifications (user_id, is_read);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_api_tokens_hash' AND object_id = OBJECT_ID(N'dbo.api_tokens'))
    CREATE NONCLUSTERED INDEX IX_api_tokens_hash ON dbo.api_tokens (token_hash);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_meeting_tasks_booking' AND object_id = OBJECT_ID(N'dbo.meeting_tasks'))
    CREATE NONCLUSTERED INDEX IX_meeting_tasks_booking ON dbo.meeting_tasks (booking_id);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_meeting_tasks_assignee' AND object_id = OBJECT_ID(N'dbo.meeting_tasks'))
    CREATE NONCLUSTERED INDEX IX_meeting_tasks_assignee ON dbo.meeting_tasks (assigned_to, status);
GO
