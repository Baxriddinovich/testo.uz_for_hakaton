<?php
session_start();
// Bu yerga admin ekanligini tekshirish kodini qo'shing (masalan: if($_SESSION['role'] != 'admin')...)
require_once '../../config/db.php';
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <title>To'lovlar Monitoringi | PayX</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; font-family: 'Inter', sans-serif; }
        .stat-card { border: none; border-radius: 15px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .table-card { border-radius: 15px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .status-success { color: #2ecc71; font-weight: bold; }
        .live-indicator { width: 10px; height: 10px; background: #e74c3c; border-radius: 50%; display: inline-block; animation: blink 1s infinite; }
        @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0.3; } 100% { opacity: 1; } }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">PayX Monitoring</h2>
            <p class="text-muted"><span class="live-indicator"></span> Real vaqt rejimida yangilanmoqda</p>
        </div>
        <button onclick="loadData()" class="btn btn-primary rounded-pill px-4">
            <i class="fas fa-sync-alt me-2"></i> Yangilash
        </button>
    </div>

    <!-- Statistika -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card stat-card bg-primary text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="small opacity-75">Bugungi tushum</div>
                        <h3 class="fw-bold mb-0" id="today-total">0 UZS</h3>
                    </div>
                    <i class="fas fa-coins fa-2x opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-success text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="small opacity-75">Muvaffaqiyatli to'lovlar</div>
                        <h3 class="fw-bold mb-0" id="success-count">0 ta</h3>
                    </div>
                    <i class="fas fa-check-circle fa-2x opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-dark text-white p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="small opacity-75">Jami foydalanuvchilar</div>
                        <h3 class="fw-bold mb-0" id="total-users">0</h3>
                    </div>
                    <i class="fas fa-users fa-2x opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Jadval -->
    <div class="card table-card">
        <div class="card-header bg-white py-3">
            <h5 class="m-0 fw-bold">Oxirgi 10 ta to'lov</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Foydalanuvchi</th>
                        <th>Summa</th>
                        <th>Vaqti</th>
                        <th>Status</th>
                        <th>Transaksiya ID</th>
                    </tr>
                </thead>
                <tbody id="payment-table">
                    <!-- Ma'lumotlar JS orqali keladi -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function loadData() {
        fetch('get_stats.php')
            .then(response => response.json())
            .then(data => {
                // Statistikani yangilash
                document.getElementById('today-total').innerText = data.today_total.toLocaleString() + ' UZS';
                document.getElementById('success-count').innerText = data.success_count + ' ta';
                document.getElementById('total-users').innerText = data.total_users;

                // Jadvalni tozalash va to'ldirish
                const tableBody = document.getElementById('payment-table');
                tableBody.innerHTML = '';

                data.recent_payments.forEach(p => {
                    tableBody.innerHTML += `
                        <tr>
                            <td>#${p.id}</td>
                            <td>
                                <div class="fw-bold">${p.name}</div>
                                <small class="text-muted">ID: ${p.user_id}</small>
                            </td>
                            <td><span class="badge bg-light text-dark fs-6">${parseInt(p.amount).toLocaleString()} UZS</span></td>
                            <td class="small">${p.created_at}</td>
                            <td><span class="status-success"><i class="fas fa-check me-1"></i> ${p.status}</span></td>
                            <td class="text-muted small">${p.transaction_id}</td>
                        </tr>
                    `;
                });
            });
    }

    // Har 10 soniyada avtomatik yangilab turish
    setInterval(loadData, 10000);
    // Birinchi marta yuklash
    loadData();
</script>

</body>
</html>