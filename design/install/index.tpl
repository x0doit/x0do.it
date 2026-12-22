        <main class="launch-main">

            <form class="launch-workspace" id="launch-form" method="post" action="/install" enctype="multipart/form-data" novalidate>

                <section class="launch-panel is-active" data-launch-panel="0">
                    <div class="launch-hero">
                        <div>
                            <h1>{i18n:589bbe7f79eda253}</h1>
                            <p>{i18n:52077ef44d2fe349}</p>
                        </div>
                    </div>
                    <div class="launch-choice-grid">
                        <button type="button" class="launch-choice is-selected" data-launch-mode="guided" aria-pressed="true">
                            <i class="fas fa-compass"></i>
                            <strong>{i18n:1ed132b0c07ebf14}</strong>
                            <span>{i18n:2877f026447a3412}</span>
                        </button>
                        <button type="button" class="launch-choice" data-launch-mode="minimal" aria-pressed="false">
                            <i class="fas fa-bolt"></i>
                            <strong>{i18n:435a486ea7175548}</strong>
                            <span>{i18n:16eda7fa74f28fe3}</span>
                        </button>
                    </div>
                </section>

                <section class="launch-panel" data-launch-panel="1">
                    <h2>{i18n:90ed1303feacc393}</h2>
                    <p class="launch-muted">{i18n:bf6b393f02312d18}</p>
                    <div class="launch-grid two">
                        <label><span>MySQL host</span><input type="text" name="db_host" value="{{db_host}}" required></label>
                        <label><span>{i18n:b3296bf68f6e407e}</span><input type="text" name="db_name" value="{{db_name}}" pattern="[A-Za-z0-9_]{1,64}" required></label>
                        <label><span>{i18n:2a5c42af7c00743b}</span><input type="text" name="db_user" value="{{db_user}}" required></label>
                        <label><span>{i18n:cb1a2074b3a027ff}</span><input type="password" name="db_pass" autocomplete="new-password"></label>
                        <label><span>{i18n:1f574e4ccbb940c5}</span><input type="text" name="db_prefix" value="{{db_prefix}}" pattern="[A-Za-z0-9_]{1,50}" required></label>
                        <label><span>{i18n:30ef9dc386eb9297}</span><input type="url" name="url" value="{{public_url}}" required></label>
                    </div>
                    <div class="launch-connection">
                        <button type="button" class="launch-btn secondary" data-launch-check><i class="fas fa-plug" aria-hidden="true"></i> {i18n:d6d828dc8806da7a}</button>
                        <p data-launch-connection role="status" aria-live="polite"></p>
                    </div>
                    <div class="launch-divider"></div>
                    <h3>{i18n:d2ea793f8c646501}</h3>
                    <div class="launch-grid two">
                        <label><span>{i18n:1da7e9372e2f45a2}</span><input type="text" name="admin_name" autocomplete="given-name" required></label>
                        <label><span>{i18n:353eafa3bb36787b}</span><input type="text" name="admin_lastname" autocomplete="family-name"></label>
                        <label><span>{i18n:eaa2da0f74c15070}</span><input type="text" name="admin_alias" pattern="[A-Za-z0-9_]{3,20}" autocomplete="username" required></label>
                        <label><span>E-mail</span><input type="email" name="admin_email" autocomplete="email" required></label>
                        <label class="launch-wide"><span>{i18n:cb1a2074b3a027ff}</span><input type="password" name="admin_password" minlength="8" autocomplete="new-password" required placeholder="{i18n:34e4ca490d0dd928}"></label>
                    </div>
                </section>

                <section class="launch-panel" data-launch-panel="2">
                    <h2>{i18n:e93acbbcec2d5d6d}</h2>
                    <p class="launch-muted">{i18n:ebc1b25c730afbf8}</p>
                    <div class="launch-section-stack">
                        <details class="launch-fieldset" open>
                            <summary class="launch-fieldset-head">
                                <span><i class="fas fa-fingerprint"></i></span>
                                <div>
                                    <strong>{i18n:c1b0efb883bbaa1e}</strong>
                                    <em>{i18n:d5c8854ada980f3d}</em>
                                </div>
                            </summary>
                            <div class="launch-grid two">
                        <label><span>{i18n:739c68da0577fbd7}</span><input type="text" name="sname" value="{{sname}}" required></label>
                        <label><span>Title pattern</span><input type="text" name="title" value="{{title}}"></label>
                        <label class="launch-wide"><span>{i18n:b3680f2cba5f35d0}</span><textarea name="descr" rows="3">{{descr}}</textarea></label>
                        <label class="launch-wide"><span>{i18n:d1c736d8c586db84}</span><input type="text" name="keywords" value="{{keywords}}"></label>
                            </div>
                        </details>
                        <details class="launch-fieldset">
                            <summary class="launch-fieldset-head">
                                <span><i class="fas fa-images"></i></span>
                                <div>
                                    <strong>{i18n:2f2bfeb36e939154}</strong>
                                    <em>{i18n:b0bdfe926c297afc}</em>
                                </div>
                            </summary>
                            <div class="launch-media-pair">
                        <label class="launch-file" data-launch-file><span><i class="fas fa-gem"></i> {i18n:cc17a4f511f22203}</span><input type="file" name="logo_file" accept="image/jpeg,image/png,image/gif,image/webp,image/x-icon"><strong data-launch-file-name>{i18n:ddf7d9ea0cd0a273}</strong></label>
                        <label class="launch-file" data-launch-file><span><i class="fas fa-star"></i> Favicon</span><input type="file" name="favicon_file" accept="image/jpeg,image/png,image/gif,image/webp,image/x-icon"><strong data-launch-file-name>{i18n:69848927253cfb63}</strong></label>
                        <label class="launch-file" data-launch-file><span><i class="fas fa-mobile-screen"></i> Apple icon</span><input type="file" name="apple_file" accept="image/jpeg,image/png,image/gif,image/webp"><strong data-launch-file-name>{i18n:69848927253cfb63}</strong></label>
                        <label class="launch-file" data-launch-file><span><i class="fas fa-share-nodes"></i> OG image</span><input type="file" name="og_file" accept="image/jpeg,image/png,image/gif,image/webp"><strong data-launch-file-name>{i18n:69848927253cfb63}</strong></label>
                            </div>
                        </details>
                        <details class="launch-fieldset">
                            <summary class="launch-fieldset-head">
                                <span><i class="fas fa-address-card"></i></span>
                                <div>
                                    <strong>{i18n:fca8d5aa3c1aef32}</strong>
                                    <em>{i18n:cbcf550b985e8842}</em>
                                </div>
                            </summary>
                            <div class="launch-grid two">
                        <label><span>{i18n:f91243a98e0aa753}</span><input type="email" name="contact_email" value="{{contact_email}}"></label>
                        <label><span>{i18n:cb9410729d40d87d}</span><input type="text" name="contact_location" value="{{contact_location}}"></label>
                        <label><span>{i18n:5b495a1375b98761}</span><input type="text" name="contact_slogan_title" value="{{contact_slogan_title}}"></label>
                        <label><span>{i18n:6d390fe280dbe27f}</span><input type="text" name="contact_slogan_text" value="{{contact_slogan_text}}"></label>
                            </div>
                        </details>
                        <details class="launch-fieldset">
                            <summary class="launch-fieldset-head">
                                <span><i class="fas fa-layer-group"></i></span>
                                <div>
                                    <strong>{i18n:0f27fa4e7c71f1ad}</strong>
                                    <em>{i18n:a374dbbfcfd5b61c}</em>
                                </div>
                            </summary>
                            <div class="launch-grid two">
                        <label><span>{i18n:2be5374173b2e683}</span><input type="text" name="footer_title" value="{{footer_title}}"></label>
                        <label><span>{i18n:099567f42a4449c2}</span><input type="text" name="footer_made_icon" value="{{footer_made_icon}}"></label>
                        <label><span>{i18n:189797b35670ed4a}</span><input type="text" name="footer_made_before" value="{{footer_made_before}}"></label>
                        <label><span>{i18n:61596274aafaf8ec}</span><input type="text" name="footer_made_after" value="{{footer_made_after}}"></label>
                        <label><span>Copyright</span><input type="text" name="footer_copyright_text" value="{{footer_copyright_text}}"></label>
                        <label><span>{i18n:d3b04324f281618f}</span><input type="text" name="footer_copyright_year" value="{{footer_copyright_year}}"></label>
                            </div>
                            <div class="launch-toggle-row">
                        <label><input type="checkbox" name="footer_auto_year" value="1"> <span>{i18n:401faf5acc16a4dc}</span></label>
                        <label><input type="checkbox" name="footer_show_socials" value="1" checked> <span>{i18n:7955f471f247fef4}</span></label>
                            </div>
                        </details>
                    </div>
                </section>

                <section class="launch-panel" data-launch-panel="3">
                    <h2>{i18n:8303ab6157301558}</h2>
                    <p class="launch-muted">{i18n:a1159e9d1a04b1ed}</p>
                    <details class="launch-fieldset" open>
                        <summary class="launch-fieldset-head">
                            <span><i class="fas fa-user"></i></span>
                            <div><strong>{i18n:11355a292cbb800b}</strong><em>{i18n:8177954dd506e209}</em></div>
                        </summary>
                    <div class="launch-grid two">
                        <label><span>{i18n:a4d612d1b7ba31c5}</span><input type="text" name="owner_nickname" value="{{owner_nickname}}"></label>
                        <label><span>{i18n:4a11b55556c77ba2}</span><input type="text" name="owner_display_name" value="{{owner_display_name}}"></label>
                        <label><span>{i18n:6cda63420d75845d}</span><input type="email" name="owner_email" value="{{owner_email}}"></label>
                        <label class="launch-file" data-launch-file><span><i class="fas fa-user"></i> {i18n:ab4a0653cc20ac44}</span><input type="file" name="owner_avatar_file" accept="image/jpeg,image/png,image/gif,image/webp"><strong data-launch-file-name>{i18n:1eaec7732f3f4082}</strong></label>
                    </div>
                    <div class="launch-grid two">
                        <label><span>{i18n:0ecebe13a3d75b96}</span><input type="text" name="hero_greeting" value="{{hero_greeting}}"></label>
                        <label><span>{i18n:ae5b23433445819e}</span><input type="text" name="hero_intro_prefix" value="{{hero_intro_prefix}}"></label>
                        <label><span>{i18n:930039fbf1b64f3c}</span><input type="text" name="hero_intro_suffix" value="{{hero_intro_suffix}}"></label>
                        <label><span>{i18n:1b17d28fa40d1ec3}</span><input type="text" name="hero_role_line_1" value="{{hero_role_line_1}}"></label>
                        <label><span>{i18n:bbf0d0f6a62f30e7}</span><input type="text" name="hero_role_line_2" value="{{hero_role_line_2}}"></label>
                        <label><span>{i18n:f8d2c9f5733697d1}</span><input type="text" name="about_link_text" value="{i18n:4288b455518491f5}"></label>
                        <label><span>{i18n:6f6415d19a045006}</span><input type="text" name="scroll_hint" value="{i18n:1d52d62f2e87531e}"></label>
                    </div>
                    <label><span>{i18n:0278ece6cd6e7e28}</span><textarea name="intro_text" rows="4">{{intro_text}}</textarea></label>
                    </details>
                    <details class="launch-fieldset">
                        <summary class="launch-fieldset-head">
                            <span><i class="fas fa-pen-nib"></i></span>
                            <div><strong>{i18n:92219a98f60d373f}</strong><em>{i18n:38c09f84a7a66642}</em></div>
                        </summary>
                    <div class="launch-grid two">
                        <label><span>{i18n:8de02ea43b2db6e8}</span><input type="text" name="services_title" value="{{services_title}}"></label>
                        <label><span>{i18n:551ee0745bb025c8}</span><input type="text" name="portfolio_title" value="{{portfolio_title}}"></label>
                        <label><span>{i18n:a0136b2776790e4d}</span><input type="text" name="portfolio_button_text" value="{{portfolio_button_text}}"></label>
                        <label><span>{i18n:df8fc76d3a33ed4f}</span><input type="text" name="theme_chips_label" value="{i18n:81be175a899c728a}"></label>
                        <label><span>{i18n:623933db30b3e813}</span><input type="text" name="contact_title" value="{{contact_title}}"></label>
                        <label><span>{i18n:fa17d5ab95fb130d}</span><input type="text" name="contact_submit_text" value="{{contact_submit_text}}"></label>
                        <label class="launch-wide"><span>{i18n:871c12756adebb68}</span><input type="text" name="contact_subtitle" value="{{contact_subtitle}}"></label>
                        <label><span>{i18n:668e155ab7f699b7}</span><input type="text" name="contact_name_label" value="{{contact_name_label}}"></label>
                        <label><span>{i18n:a1646da46b76c308}</span><input type="text" name="contact_email_label" value="{{contact_email_label}}"></label>
                        <label class="launch-wide"><span>{i18n:3b6361adcec8ea0d}</span><input type="text" name="contact_message_label" value="{{contact_message_label}}"></label>
                    </div>
                    </details>
                    <details class="launch-fieldset">
                        <summary class="launch-fieldset-head">
                            <span><i class="fas fa-chart-simple"></i></span>
                            <div><strong>{i18n:fe024288d9804016}</strong><em>{i18n:cec2f1672727a54c}</em></div>
                        </summary>
                    <div class="launch-stack">{{stats_rows}}</div>
                    </details>
                    <details class="launch-fieldset">
                        <summary class="launch-fieldset-head">
                            <span><i class="fas fa-layer-group"></i></span>
                            <div><strong>{i18n:d6f31e4be09fbfb3}</strong><em>{i18n:400938f7e958627d}</em></div>
                        </summary>
                    <div class="launch-stack" data-launch-services>{{services_rows}}</div>
                    <button type="button" class="launch-add-btn" data-launch-add="service"><i class="fas fa-plus"></i> {i18n:e5814e88900921f2}</button>
                    </details>
                    <details class="launch-fieldset">
                        <summary class="launch-fieldset-head">
                            <span><i class="fas fa-share-nodes"></i></span>
                            <div><strong>{i18n:325906e18abde785}</strong><em>{i18n:cad42a146967069f}</em></div>
                        </summary>
                    <div class="launch-social-grid">{{socials_rows}}</div>
                    </details>
                </section>

                <section class="launch-panel" data-launch-panel="4">
                    <h2>{i18n:df17fe6f9bf88152}</h2>
                    <p class="launch-muted">{i18n:264af26bbe4af7c3}</p>
                    <div class="launch-content-block">
                        <div class="launch-section-head">
                            <div>
                                <h3>{i18n:5029f02d0a9484eb}</h3>
                                <p>{i18n:57c96ca63b6e0b51}</p>
                            </div>
                            <button type="button" class="launch-add-btn" data-launch-add="project"><i class="fas fa-plus"></i> {i18n:a84d90bc78b3f3b7}</button>
                        </div>
                        <div class="launch-stack" data-launch-projects></div>
                    </div>
                    <div class="launch-content-block">
                        <div class="launch-section-head">
                            <div>
                                <h3>{i18n:c31cdbd07e6cc3a2}</h3>
                                <p>{i18n:3a50cb68c1ff8dc4}</p>
                            </div>
                            <button type="button" class="launch-add-btn" data-launch-add="post"><i class="fas fa-plus"></i> {i18n:4fbe75a465301cce}</button>
                        </div>
                        <div class="launch-stack" data-launch-posts></div>
                    </div>
                </section>

                <section class="launch-panel launch-panel-finish" data-launch-panel="5">
                    <h2>{i18n:be4bdb68a6f8e1cf}</h2>
                    <dl class="launch-review">
                        <div><dt>{i18n:b4541abdaefd3224}</dt><dd data-launch-review="sname"></dd></div>
                        <div><dt>{i18n:da82e80563d75a61}</dt><dd data-launch-review="url"></dd></div>
                        <div><dt>{i18n:9291e830d78d0f44}</dt><dd data-launch-review="admin_email"></dd></div>
                        <div><dt>{i18n:b3296bf68f6e407e}</dt><dd data-launch-review="db_name"></dd></div>
                        {{update_readiness}}
                    </dl>
                </section>

                <div class="launch-action-status" data-launch-status role="status" aria-live="polite" hidden></div>
                <footer class="launch-actions">
                    <button type="button" class="launch-btn secondary" data-launch-prev><i class="fas fa-arrow-left"></i> {i18n:1a9fb1f3cf8e189a}</button>
                    <div class="launch-progress" role="progressbar" aria-label="{i18n:a95642d636d1afea}" aria-valuemin="0" aria-valuemax="6" aria-valuenow="1"><span data-launch-progress></span></div>
                    <button type="button" class="launch-btn primary" data-launch-next>{i18n:ea58bb0bc6d40423} <i class="fas fa-arrow-right"></i></button>
                    <button type="submit" class="launch-btn primary" form="launch-form" data-launch-submit hidden>{i18n:19fe8988f2754c3e} <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </footer>
                <input type="hidden" name="launch_complete" value="1">
                <input type="hidden" name="launch_token" value="{{form_token}}">
            </form>
            <template data-launch-row-template="service">{{empty_service}}</template>
            <template data-launch-row-template="project">{{project_rows}}</template>
            <template data-launch-row-template="post">{{post_rows}}</template>
        </main>
        <div class="launch-toast" id="launch-toast" hidden></div>
