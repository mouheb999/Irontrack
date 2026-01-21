/**
 * IronTrack Settings Page JavaScript
 * Handles loading and updating user settings
 */

class SettingsManager {
    constructor() {
        this.settings = null;
        this.activeTab = 'general';
        
        // Initialize event listeners
        this.initEventListeners();
        
        // Load settings data
        this.loadSettings();
    }
    
    initEventListeners() {
        // Tab navigation
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.switchTab(e.target.getAttribute('data-tab'));
            });
        });
        
        // Save settings button
        const saveBtn = document.getElementById('save-settings');
        if (saveBtn) {
            saveBtn.addEventListener('click', () => this.saveSettings());
        }
        
        // Toggle switches
        document.querySelectorAll('.toggle-switch').forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                const settingName = e.target.getAttribute('data-setting');
                if (settingName && this.settings) {
                    // Handle nested settings (e.g., privacy.profile_visibility)
                    if (settingName.includes('.')) {
                        const [category, name] = settingName.split('.');
                        if (!this.settings[category]) this.settings[category] = {};
                        this.settings[category][name] = e.target.checked;
                    } else {
                        this.settings[settingName] = e.target.checked;
                    }
                }
            });
        });
        
        // Radio buttons
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (e.target.checked) {
                    const settingName = e.target.getAttribute('data-setting');
                    const value = e.target.value;
                    
                    if (settingName && this.settings) {
                        // Handle nested settings
                        if (settingName.includes('.')) {
                            const [category, name] = settingName.split('.');
                            if (!this.settings[category]) this.settings[category] = {};
                            this.settings[category][name] = value;
                        } else {
                            this.settings[settingName] = value;
                        }
                    }
                }
            });
        });
        
        // Select dropdowns
        document.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', (e) => {
                const settingName = e.target.getAttribute('data-setting');
                const value = e.target.value;
                
                if (settingName && this.settings) {
                    // Handle nested settings
                    if (settingName.includes('.')) {
                        const [category, name] = settingName.split('.');
                        if (!this.settings[category]) this.settings[category] = {};
                        this.settings[category][name] = value;
                    } else {
                        this.settings[settingName] = value;
                    }
                }
            });
        });
    }
    
    async loadSettings() {
        try {
            const response = await fetch('php/api/user_api.php/settings', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            // Check if response is OK before parsing JSON
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            
            const data = await response.json();
            if (data.settings) {
                this.settings = data.settings;
                this.updateSettingsUI();
            } else if (data.error) {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error loading settings:', error);
            this.showNotification('Erreur lors du chargement des paramètres: ' + error.message, 'error');
        }
    }
    
    updateSettingsUI() {
        if (!this.settings) return;
        
        // Update toggle switches
        document.querySelectorAll('.toggle-switch').forEach(toggle => {
            const settingName = toggle.getAttribute('data-setting');
            if (settingName) {
                // Handle nested settings
                if (settingName.includes('.')) {
                    const [category, name] = settingName.split('.');
                    toggle.checked = this.settings[category] && this.settings[category][name];
                } else {
                    toggle.checked = this.settings[settingName];
                }
            }
        });
        
        // Update radio buttons
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            const settingName = radio.getAttribute('data-setting');
            if (settingName) {
                let currentValue;
                
                // Handle nested settings
                if (settingName.includes('.')) {
                    const [category, name] = settingName.split('.');
                    currentValue = this.settings[category] && this.settings[category][name];
                } else {
                    currentValue = this.settings[settingName];
                }
                
                radio.checked = (radio.value === currentValue);
            }
        });
        
        // Update select dropdowns
        document.querySelectorAll('select').forEach(select => {
            const settingName = select.getAttribute('data-setting');
            if (settingName) {
                let currentValue;
                
                // Handle nested settings
                if (settingName.includes('.')) {
                    const [category, name] = settingName.split('.');
                    currentValue = this.settings[category] && this.settings[category][name];
                } else {
                    currentValue = this.settings[settingName];
                }
                
                if (currentValue) {
                    select.value = currentValue;
                }
            }
        });
    }
    
    switchTab(tabId) {
        if (!tabId) return;
        
        // Update active tab
        this.activeTab = tabId;
        
        // Update UI
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-tab') === tabId);
        });
        
        document.querySelectorAll('.settings-panel').forEach(panel => {
            panel.classList.toggle('active', panel.id === tabId);
        });
    }
    
    async saveSettings() {
        if (!this.settings) return;
        
        try {
            const response = await fetch('php/api/user_api.php/settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ settings: this.settings })
            });
            
            // Check if response is OK before parsing JSON
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            
            const result = await response.json();
            if (result.success) {
                this.showNotification('Paramètres enregistrés avec succès', 'success');
            } else if (result.error) {
                this.showNotification('Erreur: ' + result.error, 'error');
            } else {
                this.showNotification('Erreur lors de l\'enregistrement des paramètres', 'error');
            }
        } catch (error) {
            console.error('Error saving settings:', error);
            this.showNotification('Erreur lors de l\'enregistrement des paramètres: ' + error.message, 'error');
        }
    }
    
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        // Add styles
        notification.style.position = 'fixed';
        notification.style.bottom = '20px';
        notification.style.right = '20px';
        notification.style.padding = '12px 20px';
        notification.style.borderRadius = '8px';
        notification.style.backgroundColor = type === 'success' ? 'rgba(16, 185, 129, 0.9)' : type === 'error' ? 'rgba(239, 68, 68, 0.9)' : 'rgba(59, 130, 246, 0.9)';
        notification.style.color = 'white';
        notification.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
        notification.style.zIndex = '1000';
        notification.style.display = 'flex';
        notification.style.alignItems = 'center';
        notification.style.gap = '10px';
        notification.style.transition = 'all 0.3s ease';
        notification.style.transform = 'translateY(100px)';
        
        // Add to body
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateY(0)';
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.style.transform = 'translateY(100px)';
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 3000);
    }
}

// Initialize settings manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.settingsManager = new SettingsManager();
});
