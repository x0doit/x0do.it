<!-- Author: github x0doit -->
<div class="auth-backdrop" data-auth-root data-auth-initial-tab="{tab}">
    <div class="auth-container">
        <div class="auth-header">
            <h2>{site-name}</h2>
            <p id="auth-subtitle">{i18n:13b00feb9f2b2f52}</p>
        </div>

        <!-- Переключатель вкладок -->
        <div class="auth-tabs">
            <button type="button" class="auth-tab active" id="tab-btn-login" data-auth-tab="login">{i18n:63f5c2c2f95afc7b}</button>
            <button type="button" class="auth-tab" id="tab-btn-register" data-auth-tab="register">{i18n:9d91b7f27006ee4a}</button>
            <div class="auth-tab-indicator" id="tab-indicator"></div>
        </div>

        <!-- Блок вывода ошибок -->
        <div class="auth-error" id="auth-error-block">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span id="auth-error-text">{i18n:cdad9fc77a73e09a}</span>
        </div>

        <div class="auth-form-wrapper" id="auth-form-wrapper">
            <!-- Форма Входа -->
            <div class="auth-form-pane active" id="pane-login">
                <form id="form-login" data-auth-action="auth">
                    <div class="m3-text-field">
                        <input type="email" id="login-email" name="email" class="m3-text-field__input" required placeholder=" ">
                        <label for="login-email" class="m3-text-field__label">E-mail</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    </div>
                    <div class="m3-text-field">
                        <input type="password" id="login-password" name="password" class="m3-text-field__input" required placeholder=" ">
                        <label for="login-password" class="m3-text-field__label">{i18n:cb1a2074b3a027ff}</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    </div>
                    <button type="submit" class="auth-btn" id="btn-login-submit">
                        <span>{i18n:8fc9ab2eeb38ad7a}</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                    </button>
                </form>
            </div>

            <!-- Форма Регистрации -->
            <div class="auth-form-pane right" id="pane-register">
                <form id="form-register" data-auth-action="register">
                    <div class="m3-text-field">
                        <input type="text" id="reg-name" name="name" class="m3-text-field__input" required placeholder=" ">
                        <label for="reg-name" class="m3-text-field__label">{i18n:1da7e9372e2f45a2}</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    </div>
                    <div class="m3-text-field">
                        <input type="text" id="reg-lastname" name="lastname" class="m3-text-field__input" required placeholder=" ">
                        <label for="reg-lastname" class="m3-text-field__label">{i18n:353eafa3bb36787b}</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    </div>
                    <div class="m3-text-field">
                        <input type="text" id="reg-alias" name="alias" class="m3-text-field__input" required placeholder=" " pattern="^[a-zA-Z0-9_]{3,20}$" title="{i18n:5c748a5192fae2fd}">
                        <label for="reg-alias" class="m3-text-field__label">{i18n:eaa2da0f74c15070}</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"></circle><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path></svg>
                    </div>
                    <div class="m3-text-field">
                        <input type="email" id="reg-email" name="email" class="m3-text-field__input" required placeholder=" ">
                        <label for="reg-email" class="m3-text-field__label">E-mail</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    </div>
                    <div class="m3-text-field">
                        <input type="password" id="reg-password" name="password" class="m3-text-field__input" required placeholder=" " minlength="8">
                        <label for="reg-password" class="m3-text-field__label">{i18n:877f1d25d4067f88}</label>
                        <svg class="m3-text-field__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    </div>
                    <button type="submit" class="auth-btn" id="btn-reg-submit">
                        <span>{i18n:4c78b1822b887946}</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
