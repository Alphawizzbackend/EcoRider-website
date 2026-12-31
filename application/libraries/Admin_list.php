<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Filters, paging, counts and export for the admin panel lists.
 *
 * Every list is described in config/admin_lists.php. All filtering is done by the database:
 * column names and conditions come only from that file, values from the URL are always bound.
 * The export and the printable report use exactly the same conditions as the page.
 */
class Admin_list
{
    private $db;
    private $lists;
    private $page_sizes = array(25, 50, 100);

    public function __construct()
    {
        $CI = &get_instance();
        $CI->config->load('admin_lists', true);
        $this->lists = $CI->config->item('admin_lists');
        $this->db = $CI->db;
    }

    /**
     * Runs one list for the current URL. With ?export=csv or ?export=html it sends the file and ends the request.
     *
     * $fixed: "filter name => value" set by the page itself (for example the driver of a driver page).
     */
    public function run($name, $fixed = array())
    {
        $list = $this->lists[$name];
        $input = array();
        foreach ($_GET as $key => $value) {
            if (is_string($value)) {
                $input[$key] = trim($value);
            }
        }

        list($where, $binds, $filters, $errors) = $this->conditions($list, $input, $fixed);
        $from = ' FROM ' . $list['from'] . $where;

        $sort = isset($input['sort'], $list['sort'][$input['sort']]) ? $input['sort'] : key($list['sort']);
        $order = ' ORDER BY ' . $list['sort'][$sort][1];

        $export = isset($input['export']) ? $input['export'] : '';
        if (($export === 'csv' || $export === 'html') && !$errors) {
            $this->export($export, $name, $list, $from . $order, $binds, $filters);
        }

        $total = (int) $this->db->query('SELECT COUNT(*) AS c' . $from, $binds)->row()->c;
        $per_page = isset($input['per_page']) && in_array((int) $input['per_page'], $this->page_sizes) ? (int) $input['per_page'] : $this->page_sizes[0];
        $pages = max(1, (int) ceil($total / $per_page));
        $page = isset($input['page']) && ctype_digit($input['page']) ? min($pages, max(1, (int) substr($input['page'], 0, 9))) : 1;
        $offset = ($page - 1) * $per_page;

        $totals = array();
        if (!empty($list['totals'])) {
            $columns = array();
            foreach ($list['totals'] as $label => $sql) {
                $columns[] = $sql . ' AS `' . $label . '`';
            }
            $totals = $this->db->query('SELECT ' . implode(', ', $columns) . $from, $binds)->row_array();
        }

        return array(
            'rows' => $this->db->query('SELECT ' . $list['select'] . $from . $order . " LIMIT $offset, $per_page", $binds)->result_array(),
            'total' => $total,
            'totals' => $totals,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $per_page,
            'page_sizes' => $this->page_sizes,
            'offset' => $offset,
            'filters' => $filters,
            'sort' => $sort,
            'sorts' => $list['sort'],
            'errors' => $errors,
            'active' => count(array_filter($filters, function ($filter) {
                return $filter['value'] !== '';
            })),
        );
    }

    /**
     * The WHERE clause, its values, the filters for the form and messages about unusable values.
     */
    private function conditions($list, $input, $fixed)
    {
        $where = array();
        $binds = array();
        $filters = array();
        $errors = array();
        $dates = array();

        if (!empty($list['where'])) {
            $where[] = $list['where'];
        }

        foreach ($list['filters'] as $name => $filter) {
            $is_fixed = array_key_exists($name, $fixed);
            $value = $is_fixed ? (string) $fixed[$name] : (isset($input[$name]) ? $input[$name] : '');
            if ($filter['type'] === 'select' && isset($filter['lookup'])) {
                $filter['options'] = array();
                foreach ($this->db->query($filter['lookup'])->result_array() as $row) {
                    $filter['options'][$row['id']] = array($row['label']);
                }
            }

            if ($value !== '' || $is_fixed) {
                $ok = true;
                switch ($filter['type']) {
                    case 'search':
                        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), mb_substr($value, 0, 100)) . '%';
                        $parts = array();
                        foreach ($filter['columns'] as $column) {
                            $parts[] = $column . ' LIKE ?';
                            $binds[] = $like;
                        }
                        $where[] = '(' . implode(' OR ', $parts) . ')';
                        break;

                    case 'select':
                        // a value which is not offered never reaches the database
                        if (!isset($filter['options'][$value])) {
                            $ok = false;
                        } elseif (isset($filter['column'])) {
                            $where[] = $filter['column'] . ' = ?';
                            $binds[] = $value;
                        } elseif ($filter['options'][$value][1] !== '') {
                            $where[] = '(' . $filter['options'][$value][1] . ')';
                        }
                        break;

                    case 'id':
                        if (!ctype_digit($value) || strlen($value) > 18) {
                            $ok = false;
                        } else {
                            $where[] = $filter['column'] . ' = ?';
                            $binds[] = $value;
                        }
                        break;

                    case 'from':
                    case 'to':
                        if (!$this->is_date($value)) {
                            $ok = false;
                        } else {
                            $dates[isset($filter['pair']) ? $filter['pair'] : ''][$filter['type']] = $value;
                            $where[] = $filter['column'] . ($filter['type'] === 'from' ? ' >= ?' : ' < ?');
                            $binds[] = $filter['type'] === 'from' ? $value : date('Y-m-d', strtotime($value . ' +1 day'));
                        }
                        break;
                }
                if (!$ok) {
                    $errors[] = $filter['label'] . ': this value is not valid.';
                    $value = '';
                }
            }

            if (!$is_fixed && empty($filter['hidden'])) {
                $filters[$name] = array('type' => $filter['type'], 'label' => $filter['label'], 'value' => $value)
                    + ($filter['type'] === 'select' ? array('options' => $filter['options']) : array());
            }
        }

        foreach ($dates as $range) {
            if (isset($range['from'], $range['to']) && $range['from'] > $range['to']) {
                $errors[] = 'The "from" date is after the "to" date.';
            }
        }
        // never show the full list as if it was the answer to an unusable filter
        if ($errors) {
            $where[] = '1 = 0';
        }

        return array($where ? ' WHERE ' . implode(' AND ', $where) : '', $binds, $filters, $errors);
    }

    private function is_date($value)
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * The current URL with some query parameters changed (null removes one).
     */
    public static function url($change = array())
    {
        $query = array_filter(array_merge($_GET, $change), function ($value) {
            return $value !== null && $value !== '';
        });
        $path = strtok($_SERVER['REQUEST_URI'], '?');

        return $path . ($query ? '?' . http_build_query($query) : '');
    }

    private function export($type, $name, $list, $sql, $binds, $filters)
    {
        $columns = $list['export'];
        $file = $name . '_' . date('Y-m-d_His');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Cache-Control: no-store');

        if ($type === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $file . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_keys($columns), ',', '"', '\\');
            $this->each_row($list, $sql, $binds, function ($row) use ($out, $columns) {
                $line = array();
                foreach ($columns as $key) {
                    $line[] = self::csv_cell(isset($row[$key]) ? $row[$key] : '');
                }
                fputcsv($out, $line, ',', '"', '\\');
            });
            fclose($out);
            exit;
        }

        $used = array();
        foreach ($filters as $filter) {
            if ($filter['value'] !== '') {
                $shown = isset($filter['options']) ? $filter['options'][$filter['value']][0] : $filter['value'];
                $used[] = $filter['label'] . ': ' . $shown;
            }
        }
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . self::e($list['title']) . '</title><style>'
            . 'body{font-family:Arial,sans-serif;font-size:12px;margin:20px}table{border-collapse:collapse;width:100%}'
            . 'th,td{border:1px solid #bbb;padding:4px 6px;text-align:left}th{background:#eee}@media print{button{display:none}}'
            . '</style></head><body><h2>' . self::e($list['title']) . '</h2><p>Generated: ' . date('d-m-Y H:i')
            . '<br>Filters: ' . ($used ? self::e(implode(', ', $used)) : 'none')
            . '</p><button onclick="window.print()">Print / Save as PDF</button><table><thead><tr>';
        foreach ($columns as $label => $key) {
            echo '<th>' . self::e($label) . '</th>';
        }
        echo '</tr></thead><tbody>';
        $count = $this->each_row($list, $sql, $binds, function ($row) use ($columns) {
            echo '<tr>';
            foreach ($columns as $key) {
                echo '<td>' . self::e(isset($row[$key]) ? $row[$key] : '') . '</td>';
            }
            echo '</tr>';
        });
        echo '</tbody></table><p>Total records: ' . $count . '</p></body></html>';
        exit;
    }

    /**
     * Reads the whole result in parts, so a big export does not need all rows in memory.
     */
    private function each_row($list, $sql, $binds, $callback)
    {
        $size = 2000;
        $count = 0;
        do {
            $rows = $this->db->query('SELECT ' . $list['select'] . $sql . " LIMIT $count, $size", $binds)->result_array();
            foreach ($rows as $row) {
                $callback($row);
            }
            $count += count($rows);
        } while (count($rows) === $size);

        return $count;
    }

    /**
     * Text starting with = + - @ is run as a formula by Excel: keep it as text. Numbers stay numbers.
     */
    public static function csv_cell($value)
    {
        $value = (string) $value;

        return $value !== '' && !is_numeric($value) && strpbrk($value[0], "=+-@\t\r") !== false ? "'" . $value : $value;
    }

    public static function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Status word of a row. The colour belongs to the state (.ui-status.is-... in assets/css/admin-theme.css).
     */
    public static function status($label, $state = '')
    {
        $state = preg_replace('/[^a-z]/', '', strtolower($state !== '' ? $state : (string) $label));
        return '<span class="ui-status is-' . $state . '">' . self::e($label) . '</span>';
    }
}
