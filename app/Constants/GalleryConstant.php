<?php

namespace App\Constants;

final class GalleryConstant
{
    public const COLLECTION = 'gallery';

    public const PROPERTY_STATUS = 'moderation_status';

    public const PROPERTY_UPLOADER = 'uploaded_by';

    public const MAX_UPLOADS = 6;

    public const MAX_KILOBYTES = 5120;

    public const LABEL_TITLE = 'Gallery';

    public const LABEL_UPLOAD = 'Share a photo';

    public const LABEL_UPLOAD_HELP = 'Photos appear in the gallery after the organizer approves them.';

    public const LABEL_PENDING = 'Waiting for organizer approval';

    public const LABEL_MODERATION = 'Pending photos';

    public const LABEL_APPROVE = 'Approve';

    public const LABEL_REJECT = 'Reject';

    public const LABEL_EMPTY = 'No photos yet. Be the first to share a moment.';

    public const LABEL_ENDED_ONLY = 'Photo uploads open once the event has ended.';

    public const LABEL_REGISTERED_ONLY = 'Register and check in to share photos.';

    public const FLASH_UPLOADED = 'Photo uploaded. It will appear after approval.';

    public const FLASH_APPROVED = 'Photo approved.';

    public const FLASH_REJECTED = 'Photo rejected.';

    public const LABEL_UPLOADING = 'Uploading…';

    public const LABEL_PREVIEW = 'Gallery preview';

    public const LABEL_IMAGE_ALT = ':event gallery image';

    public const LABEL_CLOSE = 'Close';

    public const MESSAGE_MAX_PENDING = 'You already have the maximum pending photos for this event.';

    public const MESSAGE_NOT_PENDING = 'That photo is not waiting for review.';
}
