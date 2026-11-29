<?php

namespace App\Enums;

/** Stored status. "Scheduled" is derived: published with a future publication date. */
enum BlogPostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
