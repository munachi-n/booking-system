<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Booking System</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #333; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: 500; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        button:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; }
        .status-confirmed { color: #28a745; }
        .status-cancelled { color: #dc3545; }
        .status-pending { color: #ffc107; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Appointment Booking System</h1>
        
        <div class="grid">
            <div class="card">
                <h2>New Booking</h2>
                <form id="bookingForm">
                    <div class="form-group">
                        <label>Customer Name</label>
                        <input type="text" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="customer_email" required>
                    </div>
                    <div class="form-group">
                        <label>Service</label>
                        <select name="service_id" id="serviceSelect" required>
                            <option value="">Select a service</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="booking_date" id="bookingDate" required>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <select name="booking_time" id="timeSlot" required>
                            <option value="">Select a time</option>
                        </select>
                    </div>
                    <button type="submit">Book Appointment</button>
                </form>
            </div>
            
            <div class="card">
                <h2>Available Slots</h2>
                <div id="slotsDisplay">Select a date to see available slots</div>
            </div>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h2>Recent Bookings</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="bookingsTable">
                    <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?= $b['id'] ?></td>
                        <td><?= htmlspecialchars($b['customer_name']) ?></td>
                        <td><?= $b['booking_date'] ?></td>
                        <td><?= $b['booking_time'] ?></td>
                        <td class="status-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        const serviceSelect = document.getElementById('serviceSelect');
        const bookingDate = document.getElementById('bookingDate');
        const timeSlot = document.getElementById('timeSlot');
        
        fetch('?action=get_services')
            .then(r => r.json())
            .then(services => {
                services.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.name + ' ($' + s.price + ')';
                    serviceSelect.appendChild(opt);
                });
            });
        
        bookingDate.addEventListener('change', () => {
            if (!serviceSelect.value || !bookingDate.value) return;
            
            fetch(`?action=get_available_slots&date=${bookingDate.value}&service_id=${serviceSelect.value}`)
                .then(r => r.json())
                .then(slots => {
                    timeSlot.innerHTML = '<option value="">Select a time</option>';
                    slots.forEach(slot => {
                        const opt = document.createElement('option');
                        opt.value = slot;
                        opt.textContent = slot;
                        timeSlot.appendChild(opt);
                    });
                });
        });
        
        document.getElementById('bookingForm').addEventListener('submit', e => {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            fetch('?action=create_booking', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                if (data.success) location.reload();
            });
        });
    </script>
</body>
</html>
