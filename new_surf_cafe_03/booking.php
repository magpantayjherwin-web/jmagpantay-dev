
<?php
require_once 'config.php';
$base_rate = getSetting($pdo, 'base_hourly_rate', 50);
$min_fee = getSetting($pdo, 'minimum_fee', 75);
$equipment_fee = getSetting($pdo, 'equipment_hourly_fee', 150);
$event_rate = getSetting($pdo, 'event_hourly_rate', 1000);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Room - Bat Cave Cafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/lucide/lucide.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">
                    <i data-lucide="coffee" class="icon-brand"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-title">Bat Cave Cafe</span>
                    <span class="logo-subtitle">Malvar, Batangas</span>
                </div>
            </div>
            <ul class="nav-menu">
                <li>
                    <a href="index.php" class="nav-btn">
                        <i data-lucide="home" class="nav-icon"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li>
                    <a href="menu.php" class="nav-btn">
                        <i data-lucide="utensils" class="nav-icon"></i>
                        <span>Menu</span>
                    </a>
                </li>
                <li>
                    <a href="booking.php" class="nav-btn active">
                        <i data-lucide="calendar-check" class="nav-icon"></i>
                        <span>Book Now</span>
                    </a>
                </li>
                <li>
                    <a href="admin/" class="nav-btn nav-btn-admin">
                        <i data-lucide="shield" class="nav-icon"></i>
                        <span>Admin</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <section class="page-header">
        <div class="container">
            <div class="page-header-icon">
                <i data-lucide="calendar-check"></i>
            </div>
            <h1>Reserve Our Space</h1>
            <p>Perfect for study sessions or group gatherings</p>
        </div>
    </section>

    <section class="content-section">
        <div class="container">
            <div class="booking-layout">
                <div class="form-card">
                    <h2>
                        <i data-lucide="edit" class="card-title-icon"></i>
                        Reservation Details
                    </h2>
                    <form id="bookingForm" method="POST" action="reservation_submit.php">
                        <div class="form-group">
                            <label>
                                <i data-lucide="calendar"></i>
                                Reservation Date *
                            </label>
                            <input type="date" name="date" id="date" required min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i data-lucide="clock"></i>
                                    Start Time *
                                </label>
                                <input type="time" name="start_time" id="start_time" required>
                                <small>Between 1:00 PM - 1:00 AM</small>
                            </div>
                            <div class="form-group">
                                <label>
                                    <i data-lucide="timer"></i>
                                    Hours *
                                </label>
                                <div class="number-input-wrapper">
                                    <button type="button" class="num-btn" id="decreaseHours">
                                        <i data-lucide="minus"></i>
                                    </button>
                                    <input type="number" name="hours" id="hours" required min="1" value="2" class="animated-number">
                                    <button type="button" class="num-btn" id="increaseHours">
                                        <i data-lucide="plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="target"></i>
                                Purpose *
                            </label>
                            <select name="purpose" id="purpose" required>
                                <option value="Study">Study</option>
                                <option value="Event">Event/Gathering</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="users"></i>
                                Number of People *
                            </label>
                            <div class="number-input-wrapper">
                                <button type="button" class="num-btn" id="decreasePeople">
                                    <i data-lucide="minus"></i>
                                </button>
                                <input type="number" name="num_people" id="num_people" required min="1" max="20" value="1" class="animated-number">
                                <button type="button" class="num-btn" id="increasePeople">
                                    <i data-lucide="plus"></i>
                                </button>
                            </div>
                            <small>Max capacity: 20 persons</small>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="monitor"></i>
                                Equipment (₱150/hr each)
                            </label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="equipment[]" value="Projector">
                                    <span class="checkbox-custom"></span>
                                    <i data-lucide="projector"></i>
                                    Projector
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="equipment[]" value="Speaker & Mic">
                                    <span class="checkbox-custom"></span>
                                    <i data-lucide="mic"></i>
                                    Speaker & Mic
                                </label>
                            </div>
                        </div>

                        <div class="form-group" id="student_id_group">
                            <label>
                                <i data-lucide="credit-card"></i>
                                Student ID *
                            </label>
                            <input type="text" name="student_id" id="student_id" placeholder="e.g., 2021-12345" pattern="[A-Za-z0-9\-]+">
                            <small>Required for study reservations</small>
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="mail"></i>
                                Contact Email *
                            </label>
                            <input type="email" name="contact_email" required placeholder="your.email@example.com">
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="phone"></i>
                                Contact Phone *
                            </label>
                            <input type="tel" name="contact_phone" required placeholder="+63 912 345 6789" pattern="[0-9\+\-\s\(\)]+">
                        </div>

                        <div class="form-group">
                            <label>
                                <i data-lucide="file-text"></i>
                                Notes / Organization Name
                            </label>
                            <textarea name="notes" rows="3" placeholder="Any special requests..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i data-lucide="check-circle" class="btn-icon"></i>
                            <span>Submit Reservation</span>
                        </button>
                    </form>
                </div>

                <div class="calculator-card">
                    <h2>
                        <i data-lucide="calculator" class="card-title-icon"></i>
                        Cost Estimate
                    </h2>
                    <div class="cost-breakdown">
                        <div class="cost-row">
                            <span>Base Rate:</span>
                            <span id="baseRate" class="cost-value">₱0.00</span>
                        </div>
                        <div class="cost-row">
                            <span>Equipment:</span>
                            <span id="equipmentFees" class="cost-value">₱0.00</span>
                        </div>
                        <div class="cost-row" id="minFeeRow" style="display:none">
                            <span>Min Fee Applied:</span>
                            <span id="minFee" class="cost-value">₱0.00</span>
                        </div>
                        <hr>
                        <div class="cost-total">
                            <span>Total:</span>
                            <span id="totalCost" class="cost-value-total">₱0.00</span>
                        </div>
                    </div>
                    <p class="note">
                        <i data-lucide="info"></i>
                        Final cost confirmed upon admin approval
                    </p>
                    
                    <div class="info-box">
                        <h3>
                            <i data-lucide="tag"></i>
                            Pricing
                        </h3>
                        <ul>
                            <li>
                                <i data-lucide="check"></i>
                                Study: ₱<?= $base_rate ?>/hr (min ₱<?= $min_fee ?>)
                            </li>
                            <li>
                                <i data-lucide="check"></i>
                                Event: ₱<?= $event_rate ?>/hr
                            </li>
                            <li>
                                <i data-lucide="check"></i>
                                Equipment: ₱<?= $equipment_fee ?>/hr each
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Malvar Bat Cave Cafe</p>
        </div>
    </footer>

    <script>
        const RATES = {
            base: <?= $base_rate ?>,
            minimum: <?= $min_fee ?>,
            equipment: <?= $equipment_fee ?>,
            event: <?= $event_rate ?>
        };
    </script>
    <script src="assets/js/booking.js"></script>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>

