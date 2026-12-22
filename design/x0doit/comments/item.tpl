<div class="comment-thread {thread-class}" data-comment-thread="{comment-id}" data-parent-id="{parent-id}">
    <div class="comment-item {comment-class}" data-comment-id="{comment-id}" data-parent-id="{parent-id}">
        <a href="/{alias}" class="comment-avatar-link">
            <img src="{avatar}" alt="{name}" class="comment-avatar">
        </a>
        <div class="comment-body">
            <div class="comment-header">
                <a href="/{alias}" class="comment-author">{name}</a>
                <span class="comment-date">{date}</span>
            </div>
            {reply-context}
            <div class="comment-text" data-comment-text>{text}</div>
            <div class="comment-meta-line">{edited}</div>
            <div class="comment-actions">{actions}</div>
        </div>
    </div>
    {reply-form}
    {replies}
</div>
