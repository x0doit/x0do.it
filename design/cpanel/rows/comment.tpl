<tr{row_class} id="admin-comment-row-{id}">
    <td class="cpanel-id" data-label="ID">#{id}</td>
    <td data-label="{i18n:e8287e6063acddfd}">
        <strong>{author}</strong>
        <span class="cpanel-subline">@{alias}</span>
    </td>
    <td data-label="{i18n:4f0548d13284062e}"><a class="cpanel-title-link" href="/post/{post_id}">{post_title}</a></td>
    <td data-label="{i18n:3091aca226efa497}"><span class="cpanel-comment-text">{text}</span></td>
    <td data-label="{i18n:225077c6d4791e69}">{status}</td>
    <td data-label="{i18n:232a0ead182bb391}">{date}</td>
    <td class="cpanel-actions wide" data-label="{i18n:cad123465b9eec0c}">
        <a class="cpanel-small-btn" href="/post/{post_id}"><i class="fas fa-external-link-alt"></i><span>{i18n:ea1f40824607e0d1}</span></a>
        {actions}
    </td>
</tr>
