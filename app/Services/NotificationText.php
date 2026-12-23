<?php

namespace App\Services;

/**
 * Menyusun judul & isi notifikasi dari metadata, dalam bahasa pengguna yang sedang membacanya.
 */
class NotificationText
{
    /**
     * @return array{title:string, message:string}|null null bila metadata tidak cukup (pakai teks tersimpan)
     */
    public static function build(string $type, array $meta): ?array
    {
        $meeting = (string) ($meta['meeting_title'] ?? '');
        if ($meeting === '') {
            return null;
        }

        $date  = (string) ($meta['meeting_date'] ?? '');
        $start = (string) ($meta['start_time'] ?? '');
        $end   = (string) ($meta['end_time'] ?? '');
        $room  = (string) ($meta['room_name'] ?? '');

        switch ($type) {
            case 'meeting_invite':
                if ($date === '') {
                    return null;
                }
                if (! empty($meta['occurrence_count'])) {
                    return [
                        'title'   => t('notif_recurring_title_prefix', 'Undangan Rapat Rutin:') . ' ' . $meeting,
                        'message' => sprintf(
                            t('notif_recurring_body_tpl', 'Anda diundang ke rapat rutin "%s" (%d sesi, %s s/d %s jam %s di %s).'),
                            $meeting,
                            (int) $meta['occurrence_count'],
                            $date,
                            (string) ($meta['last_date'] ?? $date),
                            $start,
                            $room
                        ),
                    ];
                }

                return [
                    'title'   => t('notif_invite_title_prefix', 'Undangan Rapat:') . ' ' . $meeting,
                    'message' => sprintf(t('notif_invite_body_tpl', 'Anda diundang ke rapat "%s" pada %s jam %s di %s.'), $meeting, $date, $start, $room),
                ];

            case 'meeting_updated':
                if ($date === '') {
                    return null;
                }

                return [
                    'title'   => t('notif_update_title_prefix', 'Perubahan Jadwal Rapat:') . ' ' . $meeting,
                    'message' => sprintf(t('notif_update_body_tpl', 'Jadwal rapat "%s" diperbarui menjadi %s jam %s - %s di %s.'), $meeting, $date, $start, $end, $room),
                ];

            case 'meeting_reminder':
                return [
                    'title'   => t('notif_reminder_title_prefix', 'Pengingat Tutup Rapat:') . ' ' . $meeting,
                    'message' => sprintf(t('notif_reminder_body_tpl', 'Rapat "%s" (%s) telah selesai. Mohon isi notulensi atau tandai selesai.'), $meeting, $date),
                ];

            case 'meeting_cancelled':
                // Tipe ini juga dipakai untuk pencabutan undangan, yang metadatanya tidak memuat 'reason'
                if (! array_key_exists('reason', $meta)) {
                    return [
                        'title'   => t('notif_removed_title_prefix', 'Undangan Rapat Dicabut:') . ' ' . $meeting,
                        'message' => sprintf(t('notif_removed_body_tpl', 'Anda tidak lagi terdaftar sebagai peserta pada rapat "%s" tanggal %s.'), $meeting, $date),
                    ];
                }

                return [
                    'title'   => t('notif_cancel_title_prefix', 'Rapat Dibatalkan:') . ' ' . $meeting,
                    'message' => sprintf(t('notif_cancel_body_tpl', 'Rapat "%s" telah dibatalkan.'), $meeting)
                        . (! empty($meta['reason']) ? ' ' . t('reason', 'Alasan') . ': ' . $meta['reason'] : ''),
                ];

            case 'task_assigned':
                $task = (string) ($meta['task_title'] ?? '');
                if ($task === '') {
                    return null;
                }
                $due = ! empty($meta['due_date']) ? ' (' . t('deadline', 'Tenggat') . ': ' . $meta['due_date'] . ')' : '';

                return [
                    'title'   => t('new_task', 'Tugas Baru') . ': ' . $task,
                    'message' => sprintf(t('notif_task_body_tpl', 'Anda ditugaskan: "%s"%s dari rapat "%s".'), $task, $due, $meeting),
                ];

            case 'notulensi_published':
                return [
                    'title'   => t('notif_minutes_title_prefix', 'Notulensi Diterbitkan:') . ' ' . $meeting,
                    'message' => sprintf(t('notif_minutes_body_tpl', 'Hasil dan notulensi untuk rapat "%s" telah resmi diterbitkan.'), $meeting),
                ];
        }

        return null;
    }
}
