<?php
class Reminder {
    private $db;
    private $table = 'reminders';

    public function __construct($db) {
        $this->db = $db;
    }

    public function scheduleReminder($booking_id, $reminder_time, $message) {
        $sql = "INSERT INTO {$this->table} (booking_id, reminder_time, message, status, created_at)
                VALUES (:booking_id, :reminder_time, :message, 'pending', NOW())";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'booking_id' => $booking_id,
            'reminder_time' => $reminder_time,
            'message' => $message
        ]);
    }

    public function getPending() {
        $sql = "SELECT r.*, b.customer_name, b.customer_email, b.booking_date, b.booking_time
                FROM {$this->table} r
                JOIN bookings b ON r.booking_id = b.id
                WHERE r.status = 'pending' AND r.reminder_time <= NOW()";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markSent($id) {
        $sql = "UPDATE {$this->table} SET status = 'sent', sent_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function sendEmailReminder($to, $subject, $message) {
        $headers = "From: noreply@bookingsystem.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        return mail($to, $subject, $message, $headers);
    }

    public function processReminders() {
        $pending = $this->getPending();
        
        foreach ($pending as $reminder) {
            $subject = "Appointment Reminder";
            $message = sprintf(
                "Dear %s,\n\nThis is a reminder for your appointment on %s at %s.\n\n%s",
                $reminder['customer_name'],
                $reminder['booking_date'],
                $reminder['booking_time'],
                $reminder['message']
            );
            
            $this->sendEmailReminder($reminder['customer_email'], $subject, $message);
            $this->markSent($reminder['id']);
        }
        
        return count($pending);
    }
}

class CalendarIntegration {
    private $api_key;
    
    public function __construct($api_key = null) {
        $this->api_key = $api_key;
    }

    public function createEvent($booking) {
        $event = [
            'summary' => 'Appointment: ' . $booking['customer_name'],
            'description' => 'Service booking for ' . $booking['customer_email'],
            'start' => [
                'dateTime' => $booking['booking_date'] . 'T' . $booking['booking_time'] . ':00',
                'timeZone' => 'UTC'
            ],
            'end' => [
                'dateTime' => $booking['booking_date'] . 'T' . $booking['booking_time'] . ':00',
                'timeZone' => 'UTC'
            ]
        ];
        
        return $event;
    }

    public function syncToGoogleCalendar($booking) {
        if (!$this->api_key) {
            return ['error' => 'API key not configured'];
        }
        
        $event = $this->createEvent($booking);
        
        return ['success' => true, 'event' => $event];
    }

    public function syncToOutlook($booking) {
        if (!$this->api_key) {
            return ['error' => 'API key not configured'];
        }
        
        $event = $this->createEvent($booking);
        
        return ['success' => true, 'event' => $event];
    }

    public function generateICS($booking) {
        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "SUMMARY:Appointment with " . $booking['customer_name'] . "\r\n";
        $ics .= "DTSTART:" . str_replace(['-', ':'], '', $booking['booking_date']) . 'T' . str_replace(':', '', $booking['booking_time']) . "00\r\n";
        $ics .= "DTEND:" . str_replace(['-', ':'], '', $booking['booking_date']) . 'T' . str_replace(':', '', $booking['booking_time']) . "00\r\n";
        $ics .= "DESCRIPTION:Service booking\r\n";
        $ics .= "END:VEVENT\r\n";
        $ics .= "END:VCALENDAR\r\n";
        
        return $ics;
    }
}
