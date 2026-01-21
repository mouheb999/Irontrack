/**
 * IronTrack Profile Page JavaScript
 * Handles loading and updating user profile information
 */

class ProfileManager {
    constructor() {
        this.profileData = null;
        this.statsData = null;
        this.editMode = false;
        
        // Initialize event listeners
        this.initEventListeners();
        
        // Load profile data
        this.loadProfileData();
        this.loadUserStats();
    }
    
    initEventListeners() {
        // Edit buttons
        document.querySelectorAll('.btn-outline').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const section = e.target.closest('.profile-section');
                if (section) {
                    this.toggleEditMode(section);
                }
            });
        });
        
        // Avatar edit button
        const avatarEditBtn = document.querySelector('.edit-avatar');
        if (avatarEditBtn) {
            avatarEditBtn.addEventListener('click', () => this.updateAvatar());
        }
    }
    
    async loadProfileData() {
        try {
            const response = await fetch('php/api/user_api.php', {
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
            if (data.user) {
                this.profileData = data.user;
                this.updateProfileUI();
            } else if (data.error) {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error loading profile data:', error);
            this.showNotification('Erreur lors du chargement du profil: ' + error.message, 'error');
        }
    }
    
    async loadUserStats() {
        try {
            const response = await fetch('php/api/user_api.php/stats', {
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
            if (data.stats) {
                this.statsData = data.stats;
                this.updateStatsUI();
            } else if (data.error) {
                console.error('API error:', data.error);
            }
        } catch (error) {
            console.error('Error loading stats data:', error);
            // Don't show notification for stats errors to avoid overwhelming the user
        }
    }
    
    updateProfileUI() {
        const user = this.profileData;
        if (!user) return;
        
        // Update name in header
        const nameElement = document.querySelector('.profile-details h1');
        if (nameElement && user.firstname) {
            nameElement.textContent = user.firstname + ' ' + (user.lastname || '');
        }
        
        // Update personal information
        const infoItems = document.querySelectorAll('.info-item');
        infoItems.forEach(item => {
            const label = item.querySelector('label').textContent.toLowerCase();
            
            if (label.includes('nom')) {
                item.querySelector('p').textContent = (user.firstname || '') + ' ' + (user.lastname || '');
            } else if (label.includes('email')) {
                item.querySelector('p').textContent = user.email || '';
            } else if (label.includes('naissance')) {
                item.querySelector('p').textContent = user.birthdate_formatted || '';
            }
        });
        
        // Update avatar if exists
        if (user.avatar) {
            const avatarPlaceholder = document.querySelector('.avatar-placeholder');
            if (avatarPlaceholder) {
                avatarPlaceholder.innerHTML = `<img src="${user.avatar}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">`;
            }
        }
    }
    
    updateStatsUI() {
        const stats = this.statsData;
        if (!stats) return;
        
        // Update join date
        const joinDateElement = document.querySelector('.profile-details .muted-text');
        if (joinDateElement && stats.join_date) {
            const joinDate = new Date(stats.join_date);
            const month = joinDate.toLocaleString('fr-FR', { month: 'long' });
            const year = joinDate.getFullYear();
            joinDateElement.textContent = `Membre depuis ${month} ${year}`;
        }
        
        // Update stats
        const statElements = document.querySelectorAll('.profile-stats .stat');
        statElements.forEach(statElem => {
            const label = statElem.querySelector('.stat-label').textContent.toLowerCase();
            
            if (label.includes('séances')) {
                statElem.querySelector('.stat-value').textContent = stats.total_workouts || '0';
            } else if (label.includes('records')) {
                statElem.querySelector('.stat-value').textContent = stats.total_records || '0';
            } else if (label.includes('programmes')) {
                statElem.querySelector('.stat-value').textContent = stats.total_programs || '0';
            }
        });
    }
    
    toggleEditMode(section) {
        const sectionId = section.getAttribute('data-section') || 'personal';
        const editBtn = section.querySelector('.btn-outline');
        
        if (this.editMode) {
            // Save changes
            this.saveProfileChanges(section);
            editBtn.innerHTML = '<i class="fas fa-edit fa-sm"></i> Modifier';
            this.editMode = false;
            
            // Replace inputs with text
            section.querySelectorAll('.edit-input').forEach(input => {
                // Find the parent info-item
                const infoItem = input.closest('.info-item');
                if (!infoItem) return;
                
                // Get the value
                const value = input.value;
                
                // For the special case of name inputs
                if (input.name === 'firstname' || input.name === 'lastname') {
                    // Find the container div
                    const container = input.closest('div');
                    if (container && container.parentElement) {
                        // If this is the firstname input, collect both first and last name
                        if (input.name === 'firstname') {
                            const lastNameInput = container.querySelector('input[name="lastname"]');
                            const fullName = `${input.value} ${lastNameInput ? lastNameInput.value : ''}`;
                            // Replace the container with a paragraph
                            container.outerHTML = `<p>${fullName.trim()}</p>`;
                        }
                        // Skip the lastname input as we've already handled it
                    }
                } else {
                    // For other inputs, simply replace with a paragraph
                    const parent = input.parentElement;
                    if (parent) {
                        // Check if the parent is a div (for the name inputs)
                        if (parent.tagName === 'DIV' && !parent.classList.contains('info-item')) {
                            parent.outerHTML = `<p>${value}</p>`;
                        } else {
                            input.outerHTML = `<p>${value}</p>`;
                        }
                    }
                }
            });
        } else {
            // Enter edit mode
            editBtn.innerHTML = '<i class="fas fa-save fa-sm"></i> Enregistrer';
            this.editMode = true;
            
            // Replace text with inputs
            section.querySelectorAll('.info-item').forEach(item => {
                const labelElement = item.querySelector('label');
                if (!labelElement) return;
                
                const label = labelElement.textContent.toLowerCase();
                const p = item.querySelector('p');
                if (!p) return;
                
                const currentValue = p.textContent;
                
                let inputHtml = '';
                if (label.includes('naissance')) {
                    // Try to convert to YYYY-MM-DD format for the date input
                    let dateValue = '';
                    try {
                        // Try to parse the date in display format
                        const dateParts = currentValue.split(' ');
                        if (dateParts.length === 3) {
                            const day = dateParts[0].padStart(2, '0');
                            const month = {
                                'janvier': '01', 'février': '02', 'mars': '03', 'avril': '04',
                                'mai': '05', 'juin': '06', 'juillet': '07', 'août': '08',
                                'septembre': '09', 'octobre': '10', 'novembre': '11', 'décembre': '12'
                            }[dateParts[1].toLowerCase()] || '01';
                            const year = dateParts[2];
                            dateValue = `${year}-${month}-${day}`;
                        }
                    } catch (e) {
                        console.warn('Could not parse date:', currentValue);
                        dateValue = '';
                    }
                    
                    inputHtml = `<input type="date" class="edit-input" name="birthdate" value="${dateValue}" style="background:rgba(99,102,241,0.12);border:none;border-radius:0.5rem;padding:0.5rem;color:#fff;">`;
                } else if (label.includes('email')) {
                    inputHtml = `<input type="email" class="edit-input" name="email" value="${currentValue}" style="background:rgba(99,102,241,0.12);border:none;border-radius:0.5rem;padding:0.5rem;color:#fff;">`;
                } else if (label.includes('nom')) {
                    const nameParts = currentValue.split(' ');
                    const firstName = nameParts[0] || '';
                    const lastName = nameParts.slice(1).join(' ') || '';
                    
                    inputHtml = `
                        <div style="display:flex;gap:0.5rem;">
                            <input type="text" class="edit-input" name="firstname" placeholder="Prénom" value="${firstName}" style="background:rgba(99,102,241,0.12);border:none;border-radius:0.5rem;padding:0.5rem;color:#fff;flex:1;">
                            <input type="text" class="edit-input" name="lastname" placeholder="Nom" value="${lastName}" style="background:rgba(99,102,241,0.12);border:none;border-radius:0.5rem;padding:0.5rem;color:#fff;flex:1;">
                        </div>
                    `;
                } else {
                    inputHtml = `<input type="text" class="edit-input" name="${label.replace(' ', '_')}" value="${currentValue}" style="background:rgba(99,102,241,0.12);border:none;border-radius:0.5rem;padding:0.5rem;color:#fff;">`;
                }
                
                p.outerHTML = inputHtml;
            });
        }
    }
    
    async saveProfileChanges(section) {
        const formData = {};
        
        // Collect form data
        section.querySelectorAll('.edit-input').forEach(input => {
            formData[input.name] = input.value;
        });
        
        try {
            const response = await fetch('php/api/user_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            
            // Check if response is OK before parsing JSON
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            
            const result = await response.json();
            if (result.success) {
                this.showNotification('Profil mis à jour avec succès', 'success');
                // Reload profile data
                this.loadProfileData();
            } else if (result.error) {
                this.showNotification('Erreur: ' + result.error, 'error');
            } else {
                this.showNotification('Erreur lors de la mise à jour du profil', 'error');
            }
        } catch (error) {
            console.error('Error saving profile changes:', error);
            this.showNotification('Erreur lors de la mise à jour du profil: ' + error.message, 'error');
        }
    }
    
    async updateAvatar() {
        // For simplicity, we'll use a predefined list of avatar URLs
        const avatarOptions = [
            'https://ui-avatars.com/api/?name=User&background=random&color=fff',
            'https://ui-avatars.com/api/?name=Iron&background=6366f1&color=fff',
            'https://ui-avatars.com/api/?name=Track&background=ec4899&color=fff',
            'https://ui-avatars.com/api/?name=Fitness&background=0ea5e9&color=fff'
        ];
        
        // Select a random avatar
        const randomAvatar = avatarOptions[Math.floor(Math.random() * avatarOptions.length)];
        
        try {
            const response = await fetch('php/api/user_api.php/avatar', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ avatar_url: randomAvatar })
            });
            
            // Check if response is OK before parsing JSON
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            
            const result = await response.json();
            if (result.success) {
                this.showNotification('Avatar mis à jour avec succès', 'success');
                // Reload profile to show new avatar
                this.loadProfileData();
            } else if (result.error) {
                this.showNotification('Erreur: ' + result.error, 'error');
            } else {
                this.showNotification('Erreur lors de la mise à jour de l\'avatar', 'error');
            }
        } catch (error) {
            console.error('Error updating avatar:', error);
            this.showNotification('Erreur lors de la mise à jour de l\'avatar: ' + error.message, 'error');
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

// Initialize profile manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.profileManager = new ProfileManager();
});
