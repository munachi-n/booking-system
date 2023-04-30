<?php
class Service {
    private $db;
    private $table = 'services';

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} (name, description, duration_minutes, price, created_at)
                VALUES (:name, :description, :duration_minutes, :price, NOW())";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function getAll() {
        $sql = "SELECT * FROM {$this->table} ORDER BY name";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
        }
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
}

class Availability {
    private $db;
    private $table = 'availability';

    public function __construct($db) {
        $this->db = $db;
    }

    public function setRules($data) {
        $sql = "INSERT INTO {$this->table} (day_of_week, start_time, end_time, is_available)
                VALUES (:day_of_week, :start_time, :end_time, :is_available)
                ON DUPLICATE KEY UPDATE start_time = :start_time2, end_time = :end_time2, is_available = :is_available2";
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($data as $day => $rules) {
            $stmt->execute([
                'day_of_week' => $day,
                'start_time' => $rules['start'],
                'end_time' => $rules['end'],
                'is_available' => $rules['available'] ? 1 : 0,
                'start_time2' => $rules['start'],
                'end_time2' => $rules['end'],
                'is_available2' => $rules['available'] ? 1 : 0
            ]);
        }
        
        return true;
    }

    public function getRules() {
        $sql = "SELECT * FROM {$this->table} ORDER BY day_of_week";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isAvailable($date) {
        $dayOfWeek = date('N', strtotime($date));
        $sql = "SELECT * FROM {$this->table} WHERE day_of_week = :day AND is_available = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['day' => $dayOfWeek]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getBlockedDates($start, $end) {
        $sql = "SELECT * FROM {$this->table} WHERE date BETWEEN :start AND :end AND is_available = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['start' => $start, 'end' => $end]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function blockDate($date, $reason = '') {
        $sql = "INSERT INTO {$this->table} (date, is_available, reason) VALUES (:date, 0, :reason)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['date' => $date, 'reason' => $reason]);
    }
}
