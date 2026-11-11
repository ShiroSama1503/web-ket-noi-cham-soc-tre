<?php

namespace App\Models\Concerns;

/**
 * Ghi thời gian xuống DB kèm offset (VD "2026-11-20 01:00:00+00:00") để cột TIMESTAMPTZ
 * không bị hiểu sai theo timezone của session PostgreSQL (03 §1, 02 §2).
 */
trait LuuThoiGianUtc
{
    public function getDateFormat(): string
    {
        return 'Y-m-d H:i:sP';
    }
}
