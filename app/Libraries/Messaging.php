<?php

namespace App\Libraries;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use RuntimeException;

/**
 * Communication helpers: message kinds, safe HTML, attachments, and resolving who a message goes to.
 */
class Messaging
{
    public const TYPES = [
        'circular'   => ['Circular', 'Circulars', 'mega'],
        'notice'     => ['Notice', 'Notices', 'mega'],
        'assignment' => ['Assignment', 'Assignments', 'book'],
        'homework'   => ['Homework', 'Homework', 'book'],
        'diary'      => ['Diary note', 'Diary Notes', 'form'],
        'message'    => ['Message', 'Messages', 'chat'],
    ];

    /** Formatting a message may keep; everything else is reduced to its text */
    protected const TAGS = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'a', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'span',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr', 'sub', 'sup'];

    /** Parent-panel inboxes and the kinds each one shows */
    public const BOXES = [
        'homework' => ['Homework & Diary', ['assignment', 'homework', 'diary']],
        'notices'  => ['Circulars & Notices', ['circular', 'notice']],
        'messages' => ['Messages', ['message']],
    ];

    public static function box(string $type): string
    {
        foreach (self::BOXES as $k => [, $types]) {
            if (in_array($type, $types, true)) {
                return $k;
            }
        }

        return 'messages';
    }

    public const MAX_FILES = 5;
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const EXT       = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'];

    /** Clean pasted / typed HTML: allowed tags only, safe links (open in a new tab), bare web addresses made clickable */
    public static function sanitize(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '' || trim(strip_tags($html, '<img>')) === '') {
            return '';
        }
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('root');
        if (! $root) {
            return nl2br(esc(strip_tags($html)));
        }
        self::clean($root, $doc);
        self::tidy($root, $doc);
        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }

        return trim($out);
    }

    protected static function clean(DOMNode $node, DOMDocument $doc): void
    {
        foreach (iterator_to_array($node->childNodes) as $c) {
            if ($c instanceof DOMText) {
                if (! self::inLink($c)) {
                    self::linkify($c, $doc);
                }
                continue;
            }
            if (! $c instanceof DOMElement) {
                $node->removeChild($c);   // comments etc.
                continue;
            }
            $tag = strtolower($c->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'head', 'meta', 'link'], true)) {
                $node->removeChild($c);
                continue;
            }
            self::clean($c, $doc);
            $map = ['div' => 'p', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'strike' => 's', 'del' => 's', 'ins' => 'u'];
            if (isset($map[$tag]) || ! in_array($tag, self::TAGS, true)) {
                if (isset($map[$tag])) {   // rename to an allowed tag
                    $new = $doc->createElement($map[$tag]);
                    while ($c->firstChild) {
                        $new->appendChild($c->firstChild);
                    }
                    $node->replaceChild($new, $c);
                } else {                   // unwrap: keep the text, drop the tag
                    while ($c->firstChild) {
                        $node->insertBefore($c->firstChild, $c);
                    }
                    $node->removeChild($c);
                }
                continue;
            }
            // attributes: only a safe href on links (and colspan / rowspan on cells)
            $href = $tag === 'a' ? trim((string) $c->getAttribute('href')) : null;
            foreach (iterator_to_array($c->attributes) as $a) {
                if (! ($tag === 'td' || $tag === 'th') || ! in_array($a->name, ['colspan', 'rowspan'], true)) {
                    $c->removeAttribute($a->name);
                }
            }
            if ($tag === 'a') {
                if ($href !== null && preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
                    $c->setAttribute('href', $href);
                    $c->setAttribute('target', '_blank');
                    $c->setAttribute('rel', 'noopener noreferrer nofollow');
                } else {
                    while ($c->firstChild) {
                        $node->insertBefore($c->firstChild, $c);
                    }
                    $node->removeChild($c);
                }
            }
        }
    }

    /** Drop empty formatting, and wrap loose top-level text in paragraphs */
    protected static function tidy(DOMElement $root, DOMDocument $doc): void
    {
        $xp = new \DOMXPath($doc);
        do {
            $n = 0;
            foreach (iterator_to_array($xp->query('.//b|.//strong|.//i|.//em|.//u|.//s|.//span|.//sub|.//sup|.//a|.//p|.//h2|.//h3|.//h4|.//li|.//blockquote|.//ul|.//ol', $root)) as $el) {
                if (trim(str_replace("\xC2\xA0", ' ', $el->textContent)) === '' && ! $xp->query('.//br|.//hr', $el)->length) {
                    $el->parentNode->removeChild($el);
                    $n++;
                }
            }
        } while ($n);
        $inline = null;
        foreach (iterator_to_array($root->childNodes) as $c) {
            $isBlock = $c instanceof DOMElement && in_array(strtolower($c->tagName), ['p', 'ul', 'ol', 'h2', 'h3', 'h4', 'blockquote', 'table', 'hr'], true);
            if ($isBlock) {
                $inline = null;
                continue;
            }
            if ($inline === null) {
                if ($c instanceof DOMText && trim($c->nodeValue) === '') {
                    $root->removeChild($c);
                    continue;
                }
                $inline = $doc->createElement('p');
                $root->insertBefore($inline, $c);
            }
            $inline->appendChild($c);
        }
        foreach (iterator_to_array($xp->query('./p', $root)) as $pEl) {   // no stray <br> at the end of a paragraph
            while ($pEl->lastChild instanceof DOMElement && $pEl->lastChild->tagName === 'br' && $pEl->childNodes->length > 1) {
                $pEl->removeChild($pEl->lastChild);
            }
        }
    }

    protected static function inLink(DOMNode $n): bool
    {
        for ($p = $n->parentNode; $p; $p = $p->parentNode) {
            if ($p instanceof DOMElement && strtolower($p->tagName) === 'a') {
                return true;
            }
        }

        return false;
    }

    /** Turn https://… and www.… inside plain text into links */
    protected static function linkify(DOMText $t, DOMDocument $doc): void
    {
        $text = $t->nodeValue;
        if (! preg_match_all('#\b((?:https?://|www\.)[^\s<>"]+[^\s<>".,;:!?)\]\'])#iu', $text, $m, PREG_OFFSET_CAPTURE)) {
            return;
        }
        $frag = $doc->createDocumentFragment();
        $pos  = 0;
        foreach ($m[1] as [$url, $off]) {
            $frag->appendChild($doc->createTextNode(substr($text, $pos, $off - $pos)));
            $a = $doc->createElement('a');
            $a->appendChild($doc->createTextNode($url));
            $a->setAttribute('href', stripos($url, 'www.') === 0 ? 'https://' . $url : $url);
            $a->setAttribute('target', '_blank');
            $a->setAttribute('rel', 'noopener noreferrer nofollow');
            $frag->appendChild($a);
            $pos = $off + strlen($url);
        }
        $frag->appendChild($doc->createTextNode(substr($text, $pos)));
        $t->parentNode->replaceChild($frag, $t);
    }

    public static function excerpt(?string $html, int $len = 140): string
    {
        $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], [' ', ' ', ' '], (string) $html)), ENT_QUOTES, 'UTF-8')));

        return mb_strlen($t) > $len ? mb_substr($t, 0, $len - 1) . '…' : $t;
    }

    /**
     * Store uploaded files for a message (or a reply). Files live outside the public folder and are served
     * only to the school and to the families the message went to.
     * @return array saved rows
     */
    public static function saveFiles(array $files, int $schoolId, int $messageId, ?int $replyId = null): array
    {
        $files = array_values(array_filter($files, static fn ($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE));
        if (! $files) {
            return [];
        }
        if (count($files) > self::MAX_FILES) {
            throw new RuntimeException('Attach up to ' . self::MAX_FILES . ' files.');
        }
        $dir = WRITEPATH . 'uploads/messages/' . $schoolId;
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        foreach ($files as $f) {   // check every file first, so nothing is stored when one is wrong
            if (! $f->isValid()) {
                throw new RuntimeException('“' . $f->getClientName() . '” didn’t upload. Try again.');
            }
            $ext = strtolower($f->getClientExtension());
            if (! in_array($ext, self::EXT, true)) {
                throw new RuntimeException('“' . $f->getClientName() . '” isn’t allowed. Use PDF, images, Word, Excel, PowerPoint or text files.');
            }
            if ($f->getSize() > self::MAX_BYTES) {
                throw new RuntimeException('“' . $f->getClientName() . '” is bigger than 10 MB.');
            }
            $mime = (string) $f->getMimeType();
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && ! str_starts_with($mime, 'image/')) {
                throw new RuntimeException('“' . $f->getClientName() . '” isn’t a real image.');
            }
            if ($ext === 'pdf' && $mime !== 'application/pdf') {
                throw new RuntimeException('“' . $f->getClientName() . '” isn’t a real PDF.');
            }
        }
        $db  = db_connect();
        $out = [];
        try {
            foreach ($files as $f) {
                $ext  = strtolower($f->getClientExtension());
                $mime = (string) $f->getMimeType();
                $name = bin2hex(random_bytes(12)) . '.' . $ext;
                $f->move($dir, $name);
                $row = ['message_id' => $messageId, 'reply_id' => $replyId, 'path' => 'messages/' . $schoolId . '/' . $name,
                    'name' => mb_substr(preg_replace('/[^\pL\pN ._()-]/u', '_', $f->getClientName()), 0, 150), 'size' => (int) $f->getSize(), 'mime' => mb_substr($mime, 0, 100)];
                $db->table('message_files')->insert($row);
                $out[] = $row + ['id' => (int) $db->insertID()];
            }
        } catch (\Throwable $e) {
            self::deleteFiles(array_column($out, 'path'));
            throw new RuntimeException('A file couldn’t be saved. Try again.');
        }

        return $out;
    }

    public static function deleteFiles(array $paths): void
    {
        foreach ($paths as $p) {
            $f = WRITEPATH . 'uploads/' . $p;
            if (is_file($f) && str_starts_with(realpath($f), realpath(WRITEPATH . 'uploads/messages'))) {
                @unlink($f);
            }
        }
    }

    /** Student groups a notice / circular can go to (key => label) */
    public const GROUPS = [
        'new'           => 'New students',
        'hostel'        => 'Hostel students',
        'hostel_new'    => 'New hostel students',
        'transport'     => 'All bus students',
        'transport_new' => 'New transport students',
        'bus'           => 'Students of one bus',
        'trip'          => 'Students of one trip',
    ];

    /** Types that can use student groups */
    public const GROUP_TYPES = ['notice', 'circular'];

    /** SQL conditions on enrollment `e` / student `st` for a group (null = unknown group) */
    public static function groupWhere(string $group, int $id = 0): ?string
    {
        $new = '(st.admission_type = "New" AND NOT EXISTS (SELECT 1 FROM student_enrollments e0 JOIN academic_sessions a0 ON a0.id = e0.session_id
                 JOIN academic_sessions ac ON ac.id = e.session_id WHERE e0.student_id = e.student_id AND a0.start_year < ac.start_year))';
        $hostel = '(st.hostel = 1 OR EXISTS (SELECT 1 FROM hostel_allocations h WHERE h.student_id = st.id AND h.status = "Active"))';
        $tr     = 'EXISTS (SELECT 1 FROM student_transport t WHERE t.enrollment_id = e.id AND t.status = 1%s)';

        return match ($group) {
            'new'           => $new,
            'hostel'        => $hostel,
            'hostel_new'    => $hostel . ' AND ' . $new,
            'transport'     => sprintf($tr, ''),
            'transport_new' => sprintf($tr, '') . ' AND ' . $new,
            'bus'           => $id ? sprintf($tr, ' AND (SELECT COUNT(*) FROM bus_trips b WHERE b.id IN (t.pickup_trip_id, t.drop_trip_id) AND b.vehicle_id = ' . $id . ') > 0') : null,
            'trip'          => $id ? sprintf($tr, ' AND ' . $id . ' IN (t.pickup_trip_id, t.drop_trip_id)') : null,
            default         => null,
        };
    }

    /**
     * Active students of the session a message goes to.
     * $audience: school | sections (ids = section ids) | students (ids = enrollment ids) | group (ids = [group key, bus / trip id])
     */
    public static function recipients(int $schoolId, int $sessionId, string $audience, array $ids): array
    {
        $b = db_connect()->table('student_enrollments e')->select('e.id enrollment_id, e.student_id')->join('students st', 'st.id = e.student_id')
            ->where(['e.school_id' => $schoolId, 'e.session_id' => $sessionId, 'st.status' => 'Active']);
        Permissions::scope($b, 'e.section_id');   // staff limited to some classes / sections
        if ($audience === 'group') {
            $w = self::groupWhere((string) ($ids[0] ?? ''), (int) ($ids[1] ?? 0));
            if ($w === null) {
                return [];
            }

            return $b->where($w, null, false)->get()->getResultArray();
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($audience === 'sections') {
            if (! $ids) {
                return [];
            }
            $b->whereIn('e.section_id', $ids);
        } elseif ($audience === 'students') {
            if (! $ids) {
                return [];
            }
            $b->whereIn('e.id', $ids);
        }

        return $b->get()->getResultArray();
    }

    public static function size(int $b): string
    {
        return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';
    }
}
