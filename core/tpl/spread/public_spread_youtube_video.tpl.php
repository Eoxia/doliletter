<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    core/tpl/spread/public_spread_youtube_video.tpl.php
 * \ingroup doliletter
 * \brief   YouTube link of the spread, played in the page instead of given as a bare link: the player at
 *          the ratio of the video, the label of the link under it. Styled by public_spread_view.tpl.php.
 *          Expects: $youtubeEmbedUrl (doliletter_spread_get_youtube_embed_url()), $youtubeLabel.
 */
?>
<figure class="spread-video">
    <div class="spread-video__frame">
        <iframe src="<?php echo dol_escape_htmltag($youtubeEmbedUrl); ?>" title="<?php echo dol_escape_htmltag(dol_strlen($youtubeLabel) > 0 ? $youtubeLabel : 'YouTube'); ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    </div>
    <?php if (dol_strlen($youtubeLabel) > 0) { ?>
    <figcaption class="spread-video__label"><i class="fab fa-youtube"></i><?php echo dol_escape_htmltag($youtubeLabel); ?></figcaption>
    <?php } ?>
</figure>
