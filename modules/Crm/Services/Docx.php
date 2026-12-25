<?php

namespace Modules\Crm\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/** Шаблон Word без библиотек: метки [Компания] меняем на данные и показываем страницей с тем же видом. */
class Docx
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private DOMDocument $doc;
    private DOMXPath $x;
    private string $styles = '';
    private ?DOMXPath $sx  = null;

    public function __construct(string $file)
    {
        $zip = new ZipArchive();
        if (! is_file($file) || $zip->open($file) !== true) {
            throw new RuntimeException('Не открывается шаблон «' . basename($file) . '»');
        }
        $xml          = $zip->getFromName('word/document.xml');
        $this->styles = (string) $zip->getFromName('word/styles.xml');
        $zip->close();
        $this->doc = new DOMDocument();
        if (! $xml || ! $this->doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Шаблон «' . basename($file) . '» повреждён, сохраните его в Word заново');
        }
        $this->x = $this->path($this->doc);
    }

    /** Метка без скобок: регистр и ё не важны */
    public static function key(string $mark): string
    {
        return str_replace('ё', 'е', mb_strtolower(trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $mark))));
    }

    /** Все метки шаблона */
    public function marks(): array
    {
        $out = [];
        foreach ($this->x->query('//w:p') as $p) {
            preg_match_all('/\[([^\[\]]+)\]/u', $this->text($p), $m);
            array_push($out, ...array_map(self::key(...), $m[1]));
        }

        return array_values(array_unique($out));
    }

    /** Строку таблицы с меткой повторить для каждого набора данных */
    public function rows(string $mark, array $sets): void
    {
        foreach (iterator_to_array($this->x->query('//w:tr')) as $tr) {
            if (! preg_match_all('/\[([^\[\]]+)\]/u', $this->text($tr), $m) || ! in_array($mark, array_map(self::key(...), $m[1]), true)) {
                continue;
            }
            foreach ($sets as $set) {
                $new = $tr->cloneNode(true);
                $tr->parentNode->insertBefore($new, $tr);
                $this->fill($set, $new);
            }
            $tr->parentNode->removeChild($tr);
        }
    }

    /** Подставить данные. Word иногда режет метку на куски: значение кладём в первый, из остальных метку убираем. */
    public function fill(array $values, ?DOMElement $in = null): void
    {
        foreach ($this->x->query('.//w:p', $in ?? $this->doc->documentElement) as $p) {
            preg_match_all('/\[([^\[\]]+)\]/u', $this->text($p), $m, PREG_OFFSET_CAPTURE);
            foreach (array_reverse(array_keys($m[0])) as $i) {
                [$raw, $from] = $m[0][$i];
                $key          = self::key($m[1][$i][0]);
                if (! array_key_exists($key, $values)) {
                    continue;
                }
                $to  = $from + strlen($raw);
                $pos = 0;
                $put = $values[$key];
                foreach ($this->x->query('.//w:t', $p) as $t) {
                    $s   = $t->textContent;
                    $end = $pos + strlen($s);
                    if ($end > $from && $pos < $to) {
                        $t->textContent = substr($s, 0, max(0, $from - $pos)) . $put . substr($s, min(strlen($s), $to - $pos));
                        $put            = '';
                    }
                    $pos = $end;
                }
            }
        }
    }

    /** Поля листа в миллиметрах: сверху, справа, снизу, слева */
    public function margins(): array
    {
        $m = $this->x->query('//w:sectPr/w:pgMar')->item(0);

        return array_map(fn ($side) => round(((int) ($m?->getAttributeNS(self::W, $side) ?: 1134)) / 56.7, 1), ['top', 'right', 'bottom', 'left']);
    }

    public function html(): string
    {
        return $this->blocks($this->x->query('/w:document/w:body')->item(0), []);
    }

    private function blocks(DOMElement $box, array $tableStyle): string
    {
        $out = '';
        foreach ($box->childNodes as $n) {
            $out .= match ($n->localName) { 'p' => $this->paragraph($n, $tableStyle), 'tbl' => $this->table($n), default => '' };
        }

        return $out;
    }

    private function table(DOMElement $tbl): string
    {
        $id   = $this->x->evaluate('string(w:tblPr/w:tblStyle/@w:val)', $tbl);
        $css  = $this->chain($id);
        $grid = $this->x->query('w:tblPr/w:tblBorders', $tbl)->length;
        foreach ($css as $s) {
            $grid = $grid ?: $this->sx->query('w:tblPr/w:tblBorders', $s)->length;
        }
        $out = '<table class="' . ($grid ? 'lined' : 'plain') . '">';
        foreach ($this->x->query('w:tr', $tbl) as $tr) {
            $cells = $this->x->query('w:tc', $tr);
            $all   = 0;
            $w     = [];
            foreach ($cells as $i => $tc) {
                $all += $w[$i] = (int) $this->x->evaluate('string(w:tcPr/w:tcW[@w:type="dxa"]/@w:w)', $tc);
            }
            $out .= '<tr>';
            foreach ($cells as $i => $tc) {
                $span = (int) $this->x->evaluate('string(w:tcPr/w:gridSpan/@w:val)', $tc);
                $out .= '<td' . ($span > 1 ? " colspan=\"$span\"" : '') . ($all && $w[$i] ? ' style="width:' . round($w[$i] / $all * 100, 2) . '%"' : '') . '>' . $this->blocks($tc, $css) . '</td>';
            }
            $out .= '</tr>';
        }

        return $out . '</table>';
    }

    private function paragraph(DOMElement $p, array $tableStyle): string
    {
        // Откуда берётся вид абзаца: он сам, его стиль, стиль таблицы, общие настройки документа
        $id   = $this->x->evaluate('string(w:pPr/w:pStyle/@w:val)', $p);
        $from = [...$this->chain($id, 'paragraph'), ...$tableStyle];
        $get  = function (string $what, string $attr) use ($p, $from): string {
            $v = $this->x->evaluate("string(w:pPr/w:$what/@w:$attr)", $p);
            foreach ($from as $s) {
                $v = $v !== '' ? $v : $this->sx->evaluate("string(w:pPr/w:$what/@w:$attr)", $s);
            }

            return $v !== '' ? $v : ($this->sx?->evaluate("string(//w:docDefaults/w:pPrDefault/w:pPr/w:$what/@w:$attr)") ?? '');
        };
        $css  = 'margin:' . $this->em((int) $get('spacing', 'before') / 20) . ' 0 ' . $this->em((int) $get('spacing', 'after') / 20);
        $line = (int) $get('spacing', 'line');
        $css .= $line && in_array($get('spacing', 'lineRule'), ['', 'auto'], true) ? ';line-height:' . round($line / 240 * 1.15, 2) : '';
        $jc   = ['center' => 'center', 'right' => 'right', 'end' => 'right', 'both' => 'justify'][$get('jc', 'val')] ?? '';
        $css .= $jc ? ";text-align:$jc" : '';
        $css .= ($l = (int) $get('ind', 'left')) ? ';padding-left:' . $this->em($l / 20) : '';
        $css .= ($l = (int) $get('ind', 'firstLine')) ? ';text-indent:' . $this->em($l / 20) : '';
        $keep = $this->x->query('w:pPr/w:keepNext', $p)->length ? ' class="keep"' : '';

        $in = '';
        foreach ($this->x->query('.//w:r', $p) as $r) {
            $t = '';
            foreach ($r->childNodes as $n) {
                $t .= match ($n->localName) { 't' => esc($n->textContent), 'br', 'cr' => '<br>', 'tab' => "\u{2003}", default => '' };
            }
            $style = '';
            foreach (['b' => 'font-weight:700', 'i' => 'font-style:italic', 'u' => 'text-decoration:underline'] as $k => $v) {
                $style .= $this->on($r, $k, $from) ? $v . ';' : '';
            }
            $size   = (int) $this->x->evaluate('string(w:rPr/w:sz/@w:val)', $r);
            $style .= $size && $size !== 24 ? 'font-size:' . $this->em($size / 2) : '';
            $in    .= $style && $t !== '' ? "<span style=\"$style\">$t</span>" : $t;
        }

        return "<p$keep style=\"$css\">" . ($in === '' ? '<br>' : $in) . '</p>';
    }

    /** Жирный, курсив, подчёркнутый: у самого текста или у стиля абзаца */
    private function on(DOMElement $r, string $what, array $styles): bool
    {
        $n = $this->x->query("w:rPr/w:$what", $r)->item(0);
        foreach ($styles as $s) {
            $n ??= $this->sx->query("w:rPr/w:$what", $s)->item(0);
        }

        return $n && ! in_array($n->getAttributeNS(self::W, 'val'), ['0', 'false', 'none', 'off'], true);
    }

    /** Стиль и все, на которых он основан. Пустое имя - обычный абзац. */
    private function chain(string $id, string $type = 'table'): array
    {
        if (! $this->sx) {
            $d = new DOMDocument();
            $d->loadXML($this->styles ?: '<w:styles xmlns:w="' . self::W . '"/>', LIBXML_NONET | LIBXML_COMPACT);
            $this->sx = $this->path($d);
        }
        $out = [];
        $s   = $this->sx->query($id !== '' && ! str_contains($id, '"') ? "//w:style[@w:styleId=\"$id\"]" : "//w:style[@w:type=\"$type\" and @w:default=\"1\"]")->item(0);
        while ($s && count($out) < 10) {
            $out[] = $s;
            $base  = $this->sx->evaluate('string(w:basedOn/@w:val)', $s);
            $s     = $base !== '' ? $this->sx->query("//w:style[@w:styleId=\"$base\"]")->item(0) : null;
        }

        return $out;
    }

    /** Пункты в доли базового размера 12 пт: на телефоне лист уменьшается целиком */
    private function em(float $pt): string
    {
        return $pt ? round($pt / 12, 3) . 'em' : '0';
    }

    private function text(DOMElement $in): string
    {
        $s = '';
        foreach ($this->x->query('.//w:t', $in) as $t) {
            $s .= $t->textContent;
        }

        return $s;
    }

    private function path(DOMDocument $d): DOMXPath
    {
        $x = new DOMXPath($d);
        $x->registerNamespace('w', self::W);

        return $x;
    }
}
