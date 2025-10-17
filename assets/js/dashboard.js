jQuery(document).ready(function($) {
    // Initialize charts if on dashboard page
    if ($('.sci-dashboard').length > 0) {
        initializeCharts();
    }
    
    // Initialize DataTables
    if ($.fn.DataTable) {
        $('.wp-list-table').DataTable({
            pageLength: 25,
            order: [[5, 'desc']], // Sort by date column
            responsive: true
        });
    }
    
    function initializeCharts() {
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            new Chart(revenueCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: getLast7Days(),
                    datasets: [{
                        label: 'Revenue',
                        data: generateRandomData(7, 1000, 5000),
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Fee Distribution Chart
        const feeCtx = document.getElementById('feeChart');
        if (feeCtx) {
            new Chart(feeCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Commission', 'Application', 'Uber Direct'],
                    datasets: [{
                        data: [45, 35, 20],
                        backgroundColor: [
                            '#667eea',
                            '#764ba2',
                            '#f59e0b'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    }
    
    function getLast7Days() {
        const days = [];
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            days.push(date.toLocaleDateString('en-US', { weekday: 'short' }));
        }
        return days;
    }
    
    function generateRandomData(count, min, max) {
        const data = [];
        for (let i = 0; i < count; i++) {
            data.push(Math.floor(Math.random() * (max - min + 1)) + min);
        }
        return data;
    }
});