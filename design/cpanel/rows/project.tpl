<tr id="admin-project-row-{id}">
    <td class="cpanel-id" data-label="ID">#{id}</td>
    <td data-label="{i18n:0918b4ba92684eaa}">
        <a class="cpanel-title-link" href="/project/{id}">{title}</a>
    </td>
    <td data-label="{i18n:41f780fdee89f896}">{category}</td>
    <td data-label="{i18n:7784aafecc9f12f4}"><span class="cpanel-tag">{tech}</span></td>
    <td data-label="{i18n:889b78b2384bbbd9}">
        <label class="cpanel-home-toggle" title="{i18n:889b78b2384bbbd9}: {title}">
            <input type="checkbox" role="switch" data-home-project value="{id}" aria-label="{i18n:889b78b2384bbbd9}: {title}" {home-checked}>
            <span class="cpanel-home-toggle__track" aria-hidden="true"></span>
        </label>
    </td>
    <td class="cpanel-actions" data-label="{i18n:cad123465b9eec0c}">
        <button type="button" class="cpanel-icon-btn" data-cpanel-action="edit-project" data-cpanel-id="{id}" title="{i18n:59792556fd068248}"><i class="fas fa-edit"></i></button>
        <button type="button" class="cpanel-icon-btn danger" data-cpanel-action="delete-project" data-cpanel-id="{id}" title="{i18n:be99b13612015a48}"><i class="fas fa-trash-alt"></i></button>
    </td>
</tr>
