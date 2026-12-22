<!-- Author: github x0doit -->
<div class="profile-card">
    <div class="profile-avatar-container">
        <img src="{avatar}" alt="{name}" class="profile-avatar" id="user-profile-avatar-img">
        
        [own]
        <label for="avatar-file-input" class="avatar-upload-overlay" title="{i18n:bee0c752331c6b47}">
            <i class="fas fa-camera"></i>
        </label>
        <input type="file" id="avatar-file-input" class="avatar-upload-input" accept="image/*" data-profile-avatar-input>
        [/own]
    </div>

    <div class="avatar-upload-status" id="avatar-upload-status-text">{i18n:808af89de9f41f65}</div>

    <h2 class="profile-name">{name} {lastname}</h2>
    <div class="profile-alias">@{alias}</div>
    
    <span class="profile-role-badge">{role}</span>

    <div class="profile-info-grid">
        <div class="profile-info-item">
            <span class="profile-info-label">{i18n:04715d10771a6738}</span>
            <span class="profile-info-value">{reg-date}</span>
        </div>
        <div class="profile-info-item">
            <span class="profile-info-label">{i18n:a4576c9dba870b3e}</span>
            <span class="profile-info-value">#{user-id}</span>
        </div>
    </div>
</div>
