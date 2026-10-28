/**
 * Thread & Tale - Administrator Panel Scripts
 * Includes Sales Overview Chart and Interactive Product Table Controls
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sales Overview Chart (Chart.js)
    const ctx = document.getElementById('salesChart');
    if (ctx && typeof Chart !== 'undefined') {
        const salesData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'],
            orders: [120, 150, 140, 180, 160, 210, 190, 220, 240, 248],
            revenue: [120, 145, 130, 175, 155, 195, 180, 210, 225, 248]
        };

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: salesData.labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Revenue Trend',
                        data: salesData.revenue,
                        borderColor: '#9E7938',
                        backgroundColor: 'transparent',
                        borderWidth: 2.5,
                        tension: 0.4,
                        pointBackgroundColor: '#C5A059',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        yAxisID: 'y'
                    },
                    {
                        type: 'bar',
                        label: 'Orders',
                        data: salesData.orders,
                        backgroundColor: '#C5A059',
                        borderRadius: 6,
                        barThickness: 14,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 10,
                            font: { family: 'Plus Jakarta Sans', size: 11 },
                            color: '#73675C'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1C140E',
                        titleFont: { family: 'Plus Jakarta Sans', weight: 'bold' },
                        bodyFont: { family: 'Plus Jakarta Sans' },
                        padding: 10,
                        borderColor: '#C5A059',
                        borderWidth: 1
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8C8074', font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F0ECE4' },
                        ticks: { color: '#8C8074', font: { size: 11 } }
                    }
                }
            }
        });
    }

    // 2. Client-side Table Filter for Instant Search
    const searchInput = document.getElementById('tableSearchInput');
    const tableBody = document.querySelector('.admin-table tbody');
    if (searchInput && tableBody) {
        searchInput.addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase();
            const rows = tableBody.querySelectorAll('tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }

    // 3. Image Upload Real-time Preview
    const imageUploadInput = document.getElementById('productImageUpload');
    const previewContainer = document.getElementById('imagePreviewContainer');
    const previewImage = document.getElementById('imagePreviewEl');

    if (imageUploadInput && previewImage) {
        imageUploadInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size exceeds 5MB limit.');
                    this.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImage.src = e.target.result;
                    if (previewContainer) {
                        previewContainer.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
