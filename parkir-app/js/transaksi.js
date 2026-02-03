// File: js/transaksi.js

class TransaksiManager {
    constructor() {
        this.init();
    }
    
    init() {
        this.initEventListeners();
        this.initTarifDisplay();
        this.initTransactionSearch();
    }
    
    initEventListeners() {
        // Use transaction buttons
        document.querySelectorAll('.use-transaction').forEach(button => {
            button.addEventListener('click', () => {
                const kode = button.dataset.kode;
                document.getElementById('kode_transaksi').value = kode;
                this.checkTransaction(kode);
            });
        });
        
        // Transaction code input
        const kodeInput = document.getElementById('kode_transaksi');
        if (kodeInput) {
            kodeInput.addEventListener('blur', () => {
                const kode = kodeInput.value.trim();
                if (kode) {
                    this.checkTransaction(kode);
                }
            });
            
            kodeInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const kode = kodeInput.value.trim();
                    if (kode) {
                        this.checkTransaction(kode);
                    }
                }
            });
        }
        
        // Scan button
        const scanBtn = document.getElementById('scanBtn');
        if (scanBtn) {
            scanBtn.addEventListener('click', () => {
                this.openScanner();
            });
        }
        
        // Manual input button
        const manualBtn = document.getElementById('manualInputBtn');
        if (manualBtn) {
            manualBtn.addEventListener('click', () => {
                const modal = document.getElementById('scanModal');
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
                document.getElementById('kode_transaksi').focus();
            });
        }
        
        // Vehicle type change for tariff display
        const jenisSelect = document.getElementById('jenis_kendaraan');
        if (jenisSelect) {
            jenisSelect.addEventListener('change', () => {
                this.updateTarifDisplay(jenisSelect.value);
            });
            
            // Initial display
            if (jenisSelect.value) {
                this.updateTarifDisplay(jenisSelect.value);
            }
        }
    }
    
    initTarifDisplay() {
        // Fetch and cache tariff data
        this.tarifData = {};
        
        fetch('../api/get_tarif.php')
            .then(response => response.json())
            .then(data => {
                this.tarifData = data;
            })
            .catch(error => {
                console.error('Error loading tariff data:', error);
            });
    }
    
    updateTarifDisplay(jenis) {
        const tarifInfo = document.getElementById('tarifInfo');
        
        if (!jenis) {
            tarifInfo.innerHTML = '<p class="text-muted">Pilih jenis kendaraan untuk melihat tarif</p>';
            return;
        }
        
        // Check if we have cached data
        if (this.tarifData && this.tarifData[jenis]) {
            const tarif = this.tarifData[jenis];
            this.displayTarifInfo(tarifInfo, tarif);
        } else {
            // Fetch from API
            fetch(`../api/get_tarif.php?jenis=${encodeURIComponent(jenis)}`)
                .then(response => response.json())
                .then(tarif => {
                    if (tarif.error) {
                        tarifInfo.innerHTML = `
                            <p class="text-warning">Tarif tidak ditemukan untuk ${jenis}</p>
                            <p>Menggunakan tarif default:</p>
                            <ul>
                                <li>Jam pertama: Rp ${jenis === 'Mobil' ? '5,000' : jenis === 'Motor' ? '3,000' : '1,000'}</li>
                                <li>Per jam berikutnya: Rp ${jenis === 'Mobil' ? '3,000' : jenis === 'Motor' ? '1,500' : '500'}</li>
                            </ul>
                        `;
                    } else {
                        this.displayTarifInfo(tarifInfo, tarif);
                    }
                })
                .catch(error => {
                    console.error('Error loading tariff:', error);
                    tarifInfo.innerHTML = '<p class="text-danger">Gagal memuat informasi tarif</p>';
                });
        }
    }
    
    displayTarifInfo(container, tarif) {
        container.innerHTML = `
            <div class="tarif-details">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                    <div>
                        <small>Jam Pertama</small>
                        <div style="font-weight: 600; color: var(--success-color);">
                            Rp ${tarif.jam_pertama.toLocaleString()}
                        </div>
                    </div>
                    <div>
                        <small>Per Jam Berikutnya</small>
                        <div style="font-weight: 600; color: var(--success-color);">
                            Rp ${tarif.per_jam_berikutnya.toLocaleString()}
                        </div>
                    </div>
                    ${tarif.per_hari ? `
                    <div>
                        <small>Per Hari</small>
                        <div style="font-weight: 600; color: var(--success-color);">
                            Rp ${tarif.per_hari.toLocaleString()}
                        </div>
                    </div>
                    ` : ''}
                </div>
                <div class="mt-2">
                    <small class="text-muted">Durasi parkir dihitung per jam, pembulatan ke atas</small>
                </div>
            </div>
        `;
    }
    
    initTransactionSearch() {
        // Initialize search functionality for active transactions
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                const searchTerm = e.target.value.toLowerCase();
                const rows = document.querySelectorAll('.table tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        }
    }
    
    checkTransaction(kode) {
        // Show loading state
        const submitBtn = document.querySelector('#exitForm button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span>Memeriksa...</span>';
        submitBtn.disabled = true;
        
        // Fetch transaction details
        fetch(`../api/check_transaction.php?kode=${encodeURIComponent(kode)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.displayTransactionInfo(data.transaction);
                } else {
                    this.showError(data.message);
                    this.hideTransactionInfo();
                }
            })
            .catch(error => {
                console.error('Error checking transaction:', error);
                this.showError('Gagal memeriksa transaksi');
                this.hideTransactionInfo();
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
    }
    
    displayTransactionInfo(transaction) {
        const infoContainer = document.getElementById('transactionInfo');
        const submitBtn = document.querySelector('#exitForm button[type="submit"]');
        
        // Update info display
        document.getElementById('info_no_plat').textContent = transaction.no_plat;
        document.getElementById('info_jenis').textContent = transaction.jenis_kendaraan;
        document.getElementById('info_masuk').textContent = transaction.waktu_masuk;
        document.getElementById('info_durasi').textContent = transaction.durasi;
        document.getElementById('info_biaya').textContent = transaction.biaya;
        
        // Show info container
        infoContainer.style.display = 'block';
        
        // Enable submit button
        submitBtn.disabled = false;
        
        // Scroll to info
        infoContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    
    hideTransactionInfo() {
        const infoContainer = document.getElementById('transactionInfo');
        infoContainer.style.display = 'none';
    }
    
    showError(message) {
        // Create error alert
        const alert = document.createElement('div');
        alert.className = 'alert alert-error';
        alert.innerHTML = `
            <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span>${message}</span>
        `;
        
        // Insert after form
        const form = document.getElementById('exitForm') || document.getElementById('entryForm');
        if (form) {
            form.parentNode.insertBefore(alert, form);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                alert.remove();
            }, 5000);
        }
    }
    
    openScanner() {
        const modal = document.getElementById('scanModal');
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // In a real implementation, this would initialize a QR scanner
        // For now, we'll simulate scanning after 2 seconds
        setTimeout(() => {
            // Simulate successful scan
            const simulatedCode = 'TRX-' + new Date().toISOString().slice(0,10).replace(/-/g, '') + '-1234';
            document.getElementById('kode_transaksi').value = simulatedCode;
            this.checkTransaction(simulatedCode);
            
            // Close modal
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }, 2000);
    }
    
    generateQRCode(text, containerId) {
        // This would use a QR code library like qrcode.js
        // For now, we'll create a placeholder
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = `
                <div style="background: white; padding: 10px; display: inline-block;">
                    <div style="width: 200px; height: 200px; background: conic-gradient(from 0deg, #000 0% 25%, #fff 25% 50%, #000 50% 75%, #fff 75% 100%);"></div>
                    <p style="margin-top: 10px; font-size: 12px;">${text}</p>
                </div>
            `;
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.transaksiManager = new TransaksiManager();
    
    // Auto-format license plate
    const plateInput = document.getElementById('no_plat');
    if (plateInput) {
        plateInput.addEventListener('input', function(e) {
            let value = this.value.toUpperCase();
            
            // Remove all non-alphanumeric characters except spaces
            value = value.replace(/[^A-Z0-9\s]/g, '');
            
            // Format with spaces (example: B 1234 XYZ)
            if (value.length > 1) {
                value = value.replace(/([A-Z])(\d)/, '$1 $2');
                value = value.replace(/(\d{4})([A-Z])/, '$1 $2');
            }
            
            this.value = value;
        });
    }
    
    // Form submission confirmation
    const exitForm = document.getElementById('exitForm');
    if (exitForm) {
        exitForm.addEventListener('submit', function(e) {
            const kode = document.getElementById('kode_transaksi').value;
            if (!kode.trim()) {
                e.preventDefault();
                alert('Masukkan kode transaksi terlebih dahulu');
                return false;
            }
            
            return confirm('Proses transaksi keluar?');
        });
    }
    
    const entryForm = document.getElementById('entryForm');
    if (entryForm) {
        entryForm.addEventListener('submit', function(e) {
            const noPlat = document.getElementById('no_plat').value;
            const jenis = document.getElementById('jenis_kendaraan').value;
            const area = document.getElementById('area_id').value;
            
            if (!noPlat.trim() || !jenis || !area) {
                e.preventDefault();
                alert('Harap lengkapi semua field yang wajib diisi');
                return false;
            }
            
            return confirm('Proses transaksi masuk?');
        });
    }
});