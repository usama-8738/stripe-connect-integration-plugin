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
        const currency = (window.sci_dashboard && sci_dashboard.currency) || 'USD';

        // Revenue Chart (use localized data if present)
        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            const labels = (window.sci_dashboard && sci_dashboard.revenueLast7Days && sci_dashboard.revenueLast7Days.labels) || getLast7Days();
            const values = (window.sci_dashboard && sci_dashboard.revenueLast7Days && sci_dashboard.revenueLast7Days.values) || generateRandomData(7, 1000, 5000);
            new Chart(revenueCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue',
                        data: values,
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
                                    return formatCurrency(value, currency);
                                }
                            }
                        }
                    }
                }
            });
        }

        // Fee Distribution Chart (use localized data if present)
        const feeCtx = document.getElementById('feeChart');
        if (feeCtx) {
            const labels = (window.sci_dashboard && sci_dashboard.feeDistribution && sci_dashboard.feeDistribution.labels) || ['Commission', 'Application', 'Uber Direct'];
            const values = (window.sci_dashboard && sci_dashboard.feeDistribution && sci_dashboard.feeDistribution.values) || [45, 35, 20];
            new Chart(feeCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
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

    function formatCurrency(value, currency) {
        try {
            return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(value);
        } catch (e) {
            return '$' + Number(value).toLocaleString();
        }
    }
});