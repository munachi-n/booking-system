<?php
require_once 'Database.php';
require_once 'Booking.php';
require_once 'Service.php';
require_once 'Reminder.php';

$db = new Database();
$pdo = $db->getConnection();

$booking = new Booking($pdo);
$service = new Service($pdo);
$reminder = new Reminder($pdo);

$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'index':
        $bookings = $booking->getAll();
        $services = $service->getAll();
        include 'views/index.php';
        break;
        
    case 'create_booking':
        $data = [
            'customer_name' => $_POST['customer_name'],
            'customer_email' => $_POST['customer_email'],
            'service_id' => $_POST['service_id'],
            'booking_date' => $_POST['booking_date'],
            'booking_time' => $_POST['booking_time'],
            'status' => 'confirmed'
        ];
        
        if ($booking->create($data)) {
            $reminder->scheduleReminder(
                $pdo->lastInsertId(),
                date('Y-m-d H:i:s', strtotime($_POST['booking_date'] . ' -1 day')),
                'Your appointment is tomorrow!'
            );
            echo json_encode(['success' => true, 'message' => 'Booking created successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create booking']);
        }
        break;
        
    case 'get_bookings':
        $date = $_GET['date'] ?? date('Y-m-d');
        $bookings = $booking->getByDate($date);
        echo json_encode($bookings);
        break;
        
    case 'get_services':
        $services = $service->getAll();
        echo json_encode($services);
        break;
        
    case 'get_available_slots':
        $date = $_GET['date'];
        $service_id = $_GET['service_id'];
        $slots = $booking->getAvailableSlots($date, $service_id);
        echo json_encode(array_values($slots));
        break;
        
    case 'cancel_booking':
        $id = $_POST['id'];
        if ($booking->update($id, ['status' => 'cancelled'])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;
        
    case 'process_reminders':
        $count = $reminder->processReminders();
        echo json_encode(['processed' => $count]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
