<?php
/**
 * Parent Portal Data Layer
 */

if (!defined('ABSPATH')) exit;

class MFSD_Parent_Portal_Data {

    private $wpdb;
    private $course_id = null; // cached active course ID

    // Display metadata keyed by exact task_slug from wp_mfsd_task_order.
    // week/task_no ordering now comes from the DB — only icon/name/url/description live here.
    private function get_metadata(): array {
        $meta = [
            'solution_lens' => [
                'name'        => 'The Solution Lens',
                'icon'        => '🔍',
                'description' => 'Gestalt image perception exercise',
                'url'         => home_url('/my-future-self-foundation-course/week-1/the-solution-lens/'),
            ],
            'word_association' => [
                'name'        => 'Word Association',
                'icon'        => '💭',
                'description' => 'Exploring thought patterns and associations',
                'url'         => home_url('/my-future-self-foundation-course/week-1/word-association/'),
            ],
            'junk_jobs' => [
                'name'        => 'Dream & Junk Jobs',
                'icon'        => '🗑️',
                'description' => 'Dream jobs, jobs to avoid, and what they need from a career',
                'url'         => home_url('/my-future-self-foundation-course/week-2/junk-jobs/'),
            ],
            'personality_test_week_1' => [
                'name'          => 'Who Am I Part 1',
                'icon'          => '🧠',
                'description'   => 'Personality assessment',
                'url'           => home_url('/my-future-self-foundation-course/week-1/week-1-personality-test/'),
                'status_method' => 'get_personality_test_mbti_status',
            ],
            'super_strengths' => [
                'name'        => 'Super Strengths',
                'icon'        => '💪',
                'description' => 'Discovering personal strengths',
                'url'         => home_url('/my-future-self-foundation-course/week-1/super-strengths/'),
            ],
            'rag_week_1' => [
                'name'          => 'Weekly Check-in',
                'icon'          => '🚦',
                'description'   => 'Red/Amber/Green weekly reflection',
                'url'           => home_url('/my-future-self-foundation-course/week-1/week-1-rag/'),
                'status_method' => 'get_weekly_rag_status',
            ],
            // 5.0.0 — Week 2 order (spec v4.5 §1). Confirm URLs against the live pages before deploying.
            'who_inspired' => [
                'name'        => 'Who Inspired You Most',
                'icon'        => '🌟',
                'description' => 'The people who inspire them, a family guessing game',
                'url'         => home_url('/my-future-self-foundation-course/week-2/who-inspired-you-most/'),
            ],
            'wider_interests' => [
                'name'          => 'Wider Interests',
                'icon'          => '❤️',
                'description'   => 'What they love, what they want to try, and their Spark',
                'url'           => home_url('/my-future-self-foundation-course/week-2/wider-interests/'),
                'status_method' => 'get_wider_interests_status',
            ],
            'dream_life' => [
                'name'          => 'Dream Life',
                'icon'          => '🌈',
                'description'   => 'Their picture of their dream life, and first steps towards it',
                'url'           => home_url('/my-future-self-foundation-course/week-2/dream-life/'),
                'status_method' => 'get_dream_life_status',
            ],
            'rag_week_2' => [
                'name'          => 'Weekly Check-in',
                'icon'          => '🚦',
                'description'   => 'Red/Amber/Green weekly reflection',
                'url'           => home_url('/my-future-self-foundation-course/week-2/week-2-rag/'),
                'status_method' => 'get_weekly_rag_status',
            ],
            'rag_week_3' => [
                'name'          => 'Weekly Check-in',
                'icon'          => '🚦',
                'description'   => 'Red/Amber/Green weekly reflection',
                'url'           => home_url('/my-future-self-foundation-course/week-3/week-3-rag/'),
                'status_method' => 'get_weekly_rag_status',
            ],
            // 5.3.0 (#20, #21): the Debate sits under the Wheel on the same page; the URL comes from the Wheel (no week in it).
            'high_performance_wheel' => [
                'name'        => 'High Performance Wheel',
                'icon'        => '🎡',
                'description' => 'What high performance means to them, and where they want to grow',
                'url'         => function_exists('mfsd_hp_wheel_page_url') ? mfsd_hp_wheel_page_url() : home_url('/'),
            ],
            'high_performance_debate' => [
                'name'        => 'High Performance Debate',
                'icon'        => '🎯',
                'description' => 'Debating high performance with Steve, then a 1% gain to work on',
                'url'         => function_exists('mfsd_hp_wheel_page_url') ? mfsd_hp_wheel_page_url() : home_url('/'),
            ],
            // Add new task slugs here as new tasks are built
        ];
        // 5.5.0 (review S7): every RAG week up to 6 has its details, not just weeks 1–3.
        for ($w = 4; $w <= 6; $w++) {
            if (!isset($meta["rag_week_$w"])) {
                $meta["rag_week_$w"] = [
                    'name'          => 'Weekly Check-in',
                    'icon'          => '🚦',
                    'description'   => 'Red/Amber/Green weekly reflection',
                    'url'           => home_url('/my-future-self-foundation-course/'), // the Task Order page address replaces this
                    'status_method' => 'get_weekly_rag_status',
                ];
            }
        }
        // 5.4.0 (#27 spec section 6): the Task Order's page addresses win; the URLs above are only fallbacks.
        if (function_exists('mfsd_get_task_page_urls')) {
            foreach (mfsd_get_task_page_urls() as $slug => $url) {
                if (isset($meta[$slug])) $meta[$slug]['url'] = $url;
            }
        }
        return $meta;
    }

    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
    }

    // ── Internal helpers ──────────────────────────────────────────────────────

    private function get_active_course_id() {
        if ($this->course_id !== null) return $this->course_id;
        $this->course_id = (int) $this->wpdb->get_var(
            "SELECT id FROM {$this->wpdb->prefix}mfsd_courses WHERE active = 1 ORDER BY id ASC LIMIT 1"
        );
        return $this->course_id;
    }

    // ── Linking table ─────────────────────────────────────────────────────────
    public function get_linked_students($parent_user_id) {
        $table   = $this->wpdb->prefix . 'mfsd_parent_student_links';
        $results = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT psl.*, u.display_name AS student_name, u.user_email AS student_email
             FROM {$table} psl
             JOIN {$this->wpdb->users} u ON psl.student_user_id = u.ID
             WHERE psl.parent_user_id = %d AND psl.link_status = 'active'
             ORDER BY psl.is_primary_contact DESC, u.display_name ASC",
            $parent_user_id
        ));
        foreach ($results as &$student) {
            $student->year_group = get_user_meta($student->student_user_id, 'year_group', true);
            $student->school     = get_user_meta($student->student_user_id, 'school', true);
            $student->avatar_url = $this->get_profile_picture_url($student->student_user_id);
        }
        return $results;
    }

    private function get_profile_picture_url($student_id, $size = 80) {
        $meta_keys = [
            'pp_profile_pic',
            'pp_profile_photo',
            'pp_profile_image',
            'profilepress_profile_picture',
            'profilepress_profile_image',
            'wp_user_avatar',
            'pp_custom_avatar',
            'user_avatar',
        ];
        foreach ($meta_keys as $key) {
            $val = get_user_meta($student_id, $key, true);
            if (!empty($val)) {
                if (is_numeric($val)) {
                    $url = wp_get_attachment_url((int) $val);
                    if ($url) return esc_url($url);
                } elseif (filter_var($val, FILTER_VALIDATE_URL)) {
                    return esc_url($val);
                }
            }
        }

        $avatar_html = get_avatar($student_id, $size);
        if ($avatar_html && preg_match('/src=["\']([^"\']+)["\']/', $avatar_html, $m)) {
            $src = html_entity_decode($m[1]);
            if (!empty($src) && strpos($src, 'gravatar.com') === false) {
                return esc_url($src);
            }
        }

        $url = get_avatar_url($student_id, ['size' => $size, 'default' => '404']);
        if ($url && strpos($url, '404') === false) {
            return esc_url($url);
        }

        return get_avatar_url($student_id, ['size' => $size]);
    }

    // ── Course-level % ────────────────────────────────────────────────────────
    // Derived from get_student_progress() so the ring always matches the task
    // cards exactly — same status methods, same data sources.
    public function get_course_percent($student_id) {
        $progress  = $this->get_student_progress($student_id);
        $total     = 0;
        $completed = 0;

        foreach ($progress as $week_activities) {
            foreach ($week_activities as $activity) {
                if (in_array($activity['status'], ['coming_soon', 'not_available'])) continue;
                $total++;
                if ($activity['status'] === 'completed') $completed++;
            }
        }

        return $total > 0 ? round(($completed / $total) * 100) : 0;
    }

    // ── Courses for landing page ──────────────────────────────────────────────
    public function get_student_courses($student_id) {
        $courses_table = $this->wpdb->prefix . 'mfsd_courses';
        $enrol_table   = $this->wpdb->prefix . 'mfsd_enrolments';

        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$courses_table}'") !== $courses_table) {
            return [];
        }

        $has_image_col = $this->wpdb->get_results(
            "SHOW COLUMNS FROM {$courses_table} LIKE 'image_url'"
        );
        $image_select = $has_image_col ? 'c.image_url' : "'' AS image_url";

        $courses = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT c.id, c.course_name, {$image_select}
             FROM {$courses_table} c
             JOIN {$enrol_table} e ON e.course_id = c.id
             WHERE e.student_id = %d AND c.active = 1
             ORDER BY e.enrolled_date ASC",
            $student_id
        ));

        foreach ($courses as &$course) {
            $pct = $this->get_course_percent($student_id);
            $course->percent_complete = $pct;
        }

        return $courses;
    }

    // ── Activity definitions — live from wp_mfsd_task_order ───────────────────
    public function get_week_activities($week_num) {
        $order_table = $this->wpdb->prefix . 'mfsd_task_order';

        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$order_table}'") !== $order_table) {
            return [];
        }

        $course_id = $this->get_active_course_id();
        if (!$course_id) return [];

        $rows = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT task_slug, display_name, task_no
             FROM {$order_table}
             WHERE course_id = %d AND week = %d AND active = 1
             ORDER BY sequence_order ASC",
            $course_id,
            $week_num
        ));

        $activities = [];
        foreach ($rows as $row) {
            $slug = $row->task_slug;
            $activities[$slug] = $this->get_metadata()[$slug] ?? [
                'name'        => $row->display_name,
                'icon'        => '📋',
                'description' => '',
                'url'         => '',
            ];
        }

        return $activities;
    }

    public function get_available_weeks() {
        $order_table = $this->wpdb->prefix . 'mfsd_task_order';

        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$order_table}'") !== $order_table) {
            return [1];
        }

        $course_id = $this->get_active_course_id();
        if (!$course_id) return [1];

        $weeks = $this->wpdb->get_col($this->wpdb->prepare(
            "SELECT DISTINCT week FROM {$order_table}
             WHERE course_id = %d AND active = 1
             ORDER BY week ASC",
            $course_id
        ));

        return $weeks ? array_map('intval', $weeks) : [1];
    }

    // ── Master progress builder ───────────────────────────────────────────────
    public function get_student_progress($student_id) {
        $progress = [];

        // 5.6.0 (#27): show every course week (Course Manager length); weeks with tasks are live,
        // the rest are shown as coming soon.
        $db_weeks  = $this->get_available_weeks();
        $all_weeks = self::weeks_to_show($db_weeks, $this->get_course_length());

        foreach ($all_weeks as $week_num) {
            $progress[$week_num]  = [];
            $week_activities      = in_array($week_num, $db_weeks)
                ? $this->get_week_activities($week_num)
                : [];

            if (empty($week_activities)) {
                $progress[$week_num]['coming_soon'] = [
                    'status' => 'coming_soon',
                    'info'   => [
                        'name'        => "Week {$week_num} Activities",
                        'icon'        => '📚',
                        'description' => 'Coming soon',
                        'coming_soon' => true,
                    ],
                ];
                continue;
            }

            foreach ($week_activities as $activity_key => $activity_info) {

                $cp_status = $this->get_task_progress_status($student_id, $activity_key);

                if ($cp_status === 'locked') {
                    $progress[$week_num][$activity_key] = [
                        'status'        => 'locked',
                        'progress_text' => 'Complete the previous activity to unlock this one.',
                        'info'          => $activity_info,
                    ];
                    continue;
                }

                if ($cp_status === 'available') {
                    $progress[$week_num][$activity_key] = [
                        'status'        => 'not_started',
                        'progress_text' => 'Not started',
                        'info'          => $activity_info,
                    ];
                    continue;
                }

                // Resolve status method: explicit override → slug-based convention
                $method = $activity_info['status_method']
                    ?? 'get_' . str_replace('-', '_', $activity_key) . '_status';

                if (method_exists($this, $method)) {
                    // 5.5.0 (#27): Who Am I is stored under its run (slug number), not the week it sits in.
                    $status_data         = $this->$method($student_id, self::status_week($activity_key, (int) $week_num));
                    $status_data['info'] = $activity_info;

                    // task_progress is the source of truth for completion.
                    // Always override to 'completed' if the progress table says so,
                    // regardless of what the plugin-specific method returns.
                    if ($cp_status === 'completed') {
                        $status_data['status']        = 'completed';
                        $status_data['progress_text'] = $status_data['progress_text'] ?? 'Completed';
                    }

                    $progress[$week_num][$activity_key] = $status_data;
                } else {
                    // No detailed status method — derive from task progress table alone
                    $status = in_array($cp_status, ['in_progress', 'completed']) ? $cp_status : 'not_started';
                    $progress[$week_num][$activity_key] = [
                        'status'        => $status,
                        'progress_text' => ucwords(str_replace('_', ' ', $status)),
                        'info'          => $activity_info,
                    ];
                }
            }
        }

        // Second pass: lock any not_started activity that follows an incomplete one.
        $found_incomplete = false;
        foreach ($progress as $week_num => &$week_activities) {
            foreach ($week_activities as $key => &$activity) {
                if (in_array($activity['status'], ['coming_soon', 'not_available', 'locked'])) continue;
                if ($found_incomplete && $activity['status'] === 'not_started') {
                    $activity['status']        = 'locked';
                    $activity['progress_text'] = 'Complete the previous activity to unlock this one.';
                }
                if ($activity['status'] !== 'completed') {
                    $found_incomplete = true;
                }
            }
        }

        return $progress;
    }

    // ── 5.0.0 helpers ─────────────────────────────────────────────────────────

    private function table_exists(string $table): bool {
        return $this->wpdb->get_var($this->wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
    }

    /** The viewing parent's user ID, or 0 when the student is viewing their own progress. */
    private function viewing_parent_id($student_id): int {
        $viewer = (int) get_current_user_id();
        // Admins checking a student see everything, ungated (they are not a parent playing the game).
        if ($viewer && user_can($viewer, 'manage_options')) return 0;
        return ($viewer && $viewer !== (int) $student_id) ? $viewer : 0;
    }

    // ── Commitments (spec v4.5 §3) ───────────────────────────────────────────

    /**
     * A child's commitment cards that this parent may see — exactly what the Commitments
     * parent routes show: no card held for moderation, no card a producer hides from this
     * parent (mfsd_commitment_visible_to_parent). Empty when mfsd-commitments is inactive.
     */
    public function get_visible_commitments(int $child_id, int $parent_id): array {
        if (!function_exists('mfsd_get_commitments')) return [];
        // Run the 48-hour auto-confirm check first (mfsd_get_open_commitments() does it; mfsd_get_commitments()
        // doesn't), so "Waiting for you" never lists a card that has already been confirmed automatically.
        if (function_exists('mfsd_get_open_commitments')) mfsd_get_open_commitments($child_id);
        $out = [];
        foreach ((array) mfsd_get_commitments($child_id) as $card) {
            if (function_exists('mfsd_safeguarding_is_withheld')
                && mfsd_safeguarding_is_withheld($child_id, 'commitments', (string) $card['id'])) {
                continue; // held for moderation: no card, no count, no placeholder
            }
            if (!apply_filters('mfsd_commitment_visible_to_parent', true, $card, $parent_id)) {
                continue; // e.g. Dream & Junk Jobs before this parent plays the guessing game
            }
            $out[] = $card;
        }
        return $out;
    }

    /** Panel data for the parent view, or null when there's nothing to show. */
    public function get_commitments_panel(int $child_id, int $parent_id): ?array {
        if (!function_exists('mfsd_get_open_commitments')) return null;
        $cards = $this->get_visible_commitments($child_id, $parent_id);
        if (!$cards) return null;
        $sources = (array) apply_filters('mfsd_commitment_sources', []);
        $waiting = $talk = [];
        $open = $done = 0;
        foreach ($cards as $c) {
            $c['source_label'] = (string) ($sources[$c['source_task']]['label'] ?? ucwords(str_replace('_', ' ', (string) $c['source_task'])));
            if ($c['status'] === 'validated') { $done++; continue; }
            if (!in_array($c['status'], ['open', 'carried', 'not_yet', 'checked_in'], true)) continue;
            $open++;
            if ($c['status'] === 'checked_in') {
                if (empty($c['talk_requested_at'])) $waiting[] = $c; else $talk[] = $c;
            }
        }
        if (!$open && !$done) return null;
        $by_checkin = fn($a, $b) => strcmp((string) $b['checked_in_at'], (string) $a['checked_in_at']);
        usort($waiting, $by_checkin);
        usort($talk, $by_checkin);
        return ['waiting' => $waiting, 'talk' => $talk, 'open' => $open, 'done' => $done];
    }

    // ── Course management: read wp_mfsd_task_progress ─────────────────────────
    private function get_task_progress_status($student_id, $task_slug) {
        $table = $this->wpdb->prefix . 'mfsd_task_progress';
        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$table}'") !== $table) {
            return null;
        }
        $status = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT status FROM {$table}
             WHERE student_id = %d AND task_slug = %s
             ORDER BY id DESC LIMIT 1",
            $student_id, $task_slug
        ));
        return $status ?: null;
    }

    // ── Plugin-specific status methods ────────────────────────────────────────

    private function get_solution_lens_status($student_id, $week_num = 1) {
        $table = $this->wpdb->prefix . 'mfsd_lens_sessions';

        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$table}'") !== $table) {
            // Table absent — fall back to whatever task_progress says (cp_status override
            // in get_student_progress will apply). Return not_started so the activity
            // is counted in the week total rather than silently excluded.
            return ['status' => 'not_started', 'progress_text' => 'Not started'];
        }

        $session = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT * FROM {$table} WHERE student_id = %d ORDER BY started_at DESC LIMIT 1",
            $student_id
        ));

        if (!$session) {
            return ['status' => 'not_started', 'progress_text' => 'Not started'];
        }

        if ($session->status === 'complete') {
            return [
                'status'        => 'completed',
                'progress_text' => 'Completed',
                'summary_type'  => $session->summary_type ?? null,
            ];
        }

        return ['status' => 'in_progress', 'progress_text' => 'In progress'];
    }

    private function get_word_association_status($student_id, $week_num = 1) {
        $table = $this->wpdb->prefix . 'mfsd_word_associations';
        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$table}'") !== $table) {
            return ['status' => 'not_available', 'message' => 'Activity not yet configured'];
        }
        $count = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE user_id = %d", $student_id
        ));
        if ($count == 0) {
            return ['status' => 'not_started', 'progress' => 0, 'progress_text' => 'Not started'];
        }
        $responses = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT wa.*, fc.word, fc.category
             FROM {$table} wa
             LEFT JOIN {$this->wpdb->prefix}mfsd_flashcards_cards fc ON wa.card_id = fc.id
             WHERE wa.user_id = %d ORDER BY wa.created_at DESC",
            $student_id
        ));
        $with_summary = count(array_filter((array) $responses, fn($r) => !empty($r->ai_summary)));
        return [
            'status'         => $with_summary > 0 ? 'completed' : 'in_progress',
            'progress'       => (int) $count,
            'progress_text'  => $count . ' words completed',
            'responses'      => $responses,
            'has_ai_summary' => $with_summary > 0,
        ];
    }

    private function get_junk_jobs_status($student_id, $week_num = 1) {
        $table = $this->wpdb->prefix . 'mfsd_ai_junk_jobs_results';
        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$table}'") !== $table) {
            return ['status' => 'not_available', 'message' => 'Activity not yet configured'];
        }
        $result = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d", $student_id
        ));
        if (!$result) {
            return ['status' => 'not_started', 'progress' => 0, 'progress_text' => 'Not started'];
        }
        // Dream & Junk Jobs v5: dream half, then junk half, then combined results.
        // A legacy junk-only row (completed, no dream half) stays completed for the course.
        $status_map = [
            'not_started'       => ['status' => 'not_started', 'step' => 0, 'text' => 'Not started'],
            'dream_in_progress' => ['status' => 'in_progress', 'step' => 1, 'text' => 'Choosing dream jobs'],
            'dream_reasons'     => ['status' => 'in_progress', 'step' => 2, 'text' => 'Writing dream job reasons'],
            'dream_done'        => ['status' => 'in_progress', 'step' => 3, 'text' => 'Dream half done'],
            'in_progress'       => ['status' => 'in_progress', 'step' => 4, 'text' => 'Choosing junk jobs'],
            'reasons'           => ['status' => 'in_progress', 'step' => 5, 'text' => 'Writing junk job reasons'],
            'commit'            => ['status' => 'in_progress', 'step' => 6, 'text' => 'Choosing their action'], // 5.0.0 (DJJ §17)
            'completed'         => ['status' => 'completed',   'step' => 7, 'text' => 'Completed'],
        ];
        $info       = $status_map[$result->status] ?? $status_map['not_started'];
        $dream_jobs = !empty($result->dream_ranking_json) ? json_decode($result->dream_ranking_json, true) : [];
        $legacy     = empty($result->dream_items_json) && in_array($result->status, ['in_progress', 'reasons', 'completed'], true);
        if ($legacy && $result->status === 'completed') {
            $info['text'] = 'Junk half done · dream half to do';
        }
        $out = [
            'status'        => $info['status'],
            'db_status'     => $result->status,
            'progress'      => $info['step'],
            'progress_max'  => 7,
            'progress_text' => $info['text'],
            'legacy'        => $legacy,
            'dream_jobs'    => is_array($dream_jobs) ? $dream_jobs : [],
            'jobs'          => !empty($result->jobs_json)    ? json_decode($result->jobs_json, true)    : [],
            'ranking'       => !empty($result->ranking_json) ? json_decode($result->ranking_json, true) : [],
        ];

        // Guessing-game gate (DJJ §17.6): a parent sees no jobs until THEY have played.
        // Only once the guesses table exists (DJJ 7.0.0); before that, behaviour is unchanged.
        $parent_id = $this->viewing_parent_id($student_id);
        $gtable    = $this->wpdb->prefix . 'mfsd_djj_guesses';
        if ($parent_id && $result->status === 'completed' && !$legacy && $this->table_exists($gtable)) {
            $guess = $this->wpdb->get_row($this->wpdb->prepare(
                "SELECT score, deck_json, completed_at FROM {$gtable} WHERE parent_id = %d AND child_id = %d LIMIT 1",
                $parent_id, $student_id
            ));
            if (!$guess || empty($guess->completed_at)) {
                $out['gated']         = true;
                $out['progress_text'] = 'Completed · play the guessing game to see their results';
                $out['dream_jobs']    = [];
                $out['jobs']          = [];
                $out['ranking']       = [];
            } else {
                $deck = json_decode((string) $guess->deck_json, true);
                $out['guess_text'] = sprintf('You guessed %d of %d', (int) $guess->score, is_array($deck) ? count($deck) : 0);
            }
        }
        return $out;
    }

    // ── Wider Interests (spec v4.5 §2.1) — never exposes loves, tries, the Spark or swipes ──
    private function get_wider_interests_status($student_id, $week_num = 2) {
        $table = $this->wpdb->prefix . 'mfsd_wi_results';
        if (!$this->table_exists($table)) {
            return ['status' => 'not_started', 'progress' => 0, 'progress_max' => 3, 'progress_text' => 'Not started'];
        }
        $row = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT status, loves_ranked, spark_commitment_id, completed_at FROM {$table} WHERE user_id = %d LIMIT 1",
            $student_id
        ));
        if (!$row) {
            return ['status' => 'not_started', 'progress' => 0, 'progress_max' => 3, 'progress_text' => 'Not started'];
        }
        if (empty($row->completed_at)) {
            // 5.1.0: read Wider Interests' own status column (swiping, custom, shortlist, deepdive, spark,
            // summary). 5.0.0 guessed from loves_ranked, so a child with no loves, or one whose Spark was
            // saved while Steve's summary was still to come, showed "Exploring interests".
            $st = (string) ($row->status ?? '');
            if ($st === 'summary') {
                return ['status' => 'in_progress', 'progress' => 2, 'progress_max' => 3, 'progress_text' => 'Spark chosen, nearly done'];
            }
            if (in_array($st, ['deepdive', 'spark'], true)) {
                return ['status' => 'in_progress', 'progress' => 2, 'progress_max' => 3, 'progress_text' => 'Choosing their Spark'];
            }
            return ['status' => 'in_progress', 'progress' => 1, 'progress_max' => 3, 'progress_text' => 'Exploring interests'];
        }
        $out = ['status' => 'completed', 'progress' => 3, 'progress_max' => 3, 'progress_text' => 'Completed'];
        $parent_id = $this->viewing_parent_id($student_id);
        $ptable    = $this->wpdb->prefix . 'mfsd_wi_predictions';
        if ($parent_id && $this->table_exists($ptable)) {
            $pred = $this->wpdb->get_row($this->wpdb->prepare(
                "SELECT score, revealed_at FROM {$ptable} WHERE parent_id = %d AND child_id = %d LIMIT 1",
                $parent_id, $student_id
            ));
            if (!$pred || empty($pred->revealed_at)) {
                $out['gated']         = true;
                $out['progress_text'] = 'Completed · make your prediction to see their results';
            } else {
                $score = rtrim(rtrim(number_format((float) $pred->score, 1), '0'), '.');
                $out['progress_text'] = 'Completed · you guessed ' . $score . ' of 3';
            }
        }
        return $out;
    }

    // ── Dream Life (spec v4.5 §2.2) ───────────────────────────────────────────
    private function get_dream_life_status($student_id, $week_num = 2) {
        $table = $this->wpdb->prefix . 'mfsd_dream_life_results';
        if (!$this->table_exists($table)) {
            return ['status' => 'not_started', 'progress' => 0, 'progress_max' => 4, 'progress_text' => 'Not started'];
        }
        $db_status = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT status FROM {$table} WHERE user_id = %d LIMIT 1", $student_id
        ));
        $map = [
            'not_started' => ['not_started', 0, 'Not started'],
            'in_progress' => ['in_progress', 1, 'Choosing their dreams'],
            'reasons'     => ['in_progress', 2, 'Writing about their dreams'],
            'first_steps' => ['in_progress', 3, 'Choosing their first steps'], // Dream Life 3.0.0
            'completed'   => ['completed',   4, 'Completed'],
        ];
        $m = $map[$db_status ?: 'not_started'] ?? $map['not_started'];
        $out = ['status' => $m[0], 'progress' => $m[1], 'progress_max' => 4, 'progress_text' => $m[2]];
        if ($m[0] === 'completed' && function_exists('mfsd_get_commitments')) {
            $cards = $this->viewing_parent_id($student_id)
                ? $this->get_visible_commitments((int) $student_id, $this->viewing_parent_id($student_id))
                : (array) mfsd_get_commitments((int) $student_id);
            $steps = array_filter($cards, fn($c) => ($c['source_task'] ?? '') === 'dream_life'
                && in_array($c['status'] ?? '', ['open', 'carried', 'not_yet', 'checked_in'], true));
            $n = count($steps);
            if ($n > 0) {
                $out['progress_text'] = 'Completed · ' . $n . ' first step' . ($n === 1 ? '' : 's') . ' on their home screen';
            }
        }
        return $out;
    }

    // ── High Performance Wheel and Debate (5.3.0, #20/#21). No default week argument (C12). ──

    private function get_high_performance_wheel_status($student_id) {
        $parent = $this->viewing_parent_id($student_id);
        $a      = function_exists('mfsd_hp_wheel_completed_attempt') ? $this->hp_wheel_attempt((int) $student_id) : null;
        $pred   = null;
        if ($a && $parent && $a['status'] === 'completed' && $this->table_exists($this->wpdb->prefix . 'mfsd_hp_wheel_predictions')) {
            $m = $this->wpdb->get_var($this->wpdb->prepare(
                "SELECT matched FROM {$this->wpdb->prefix}mfsd_hp_wheel_predictions WHERE attempt_id = %d AND parent_id = %d", (int) $a['id'], $parent
            ));
            $pred = $m === null ? null : (int) $m;
        }
        return self::hp_wheel_status($a, (bool) $parent, $pred);
    }

    /** The child's course attempt, in progress or completed. */
    private function hp_wheel_attempt(int $student_id): ?array {
        $t = $this->wpdb->prefix . 'mfsd_hp_wheel_attempts';
        if (!$this->table_exists($t)) return null;
        $row = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT id, opener, ranking_json, status FROM {$t} WHERE user_id = %d AND context = 'foundation' ORDER BY attempt_no DESC LIMIT 1", $student_id
        ), ARRAY_A);
        return $row ?: null;
    }

    private function get_high_performance_debate_status($student_id) {
        $t = $this->wpdb->prefix . 'mfsd_hp_debate_attempts';
        $w = $this->hp_wheel_attempt((int) $student_id);
        if (!$w || !$this->table_exists($t)) return self::hp_debate_status(null);
        $row = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT prompts_json, answers_json, status FROM {$t} WHERE wheel_attempt_id = %d", (int) $w['id']
        ), ARRAY_A);
        $parent    = $this->viewing_parent_id($student_id);
        $predicted = $parent && function_exists('mfsd_hp_wheel_parent_has_predicted') ? mfsd_hp_wheel_parent_has_predicted((int) $student_id, $parent) : false;
        return self::hp_debate_status($row ?: null, (bool) $parent, $predicted);
    }

    /** $matched: this parent's score, or null when they haven't predicted (or a student is viewing). */
    public static function hp_wheel_status(?array $a, bool $parent_viewing, ?int $matched): array {
        if (!$a) return ['status' => 'not_started', 'progress' => 0, 'progress_max' => 3, 'progress_text' => 'Not started'];
        if ($a['status'] !== 'completed') {
            $ranked = json_decode((string) $a['ranking_json'], true);
            return !empty($ranked)
                ? ['status' => 'in_progress', 'progress' => 2, 'progress_max' => 3, 'progress_text' => 'Rating their top 4']
                : ['status' => 'in_progress', 'progress' => 1, 'progress_max' => 3, 'progress_text' => 'Ranking'];
        }
        $out = ['status' => 'completed', 'progress' => 3, 'progress_max' => 3, 'progress_text' => 'Completed'];
        if ($parent_viewing) {
            if ($matched === null) {
                $out['gated']         = true;
                $out['progress_text'] = 'Completed · your prediction is waiting';
            } else {
                $out['progress_text'] = 'Completed · you guessed ' . $matched . ' of 4';
            }
        }
        return $out;
    }

    /** A parent who hasn't predicted on the Wheel sees the Debate as gated (as the Wheel). */
    public static function hp_debate_status(?array $d, bool $parent_viewing = false, bool $predicted = false): array {
        if (!$d) return ['status' => 'not_started', 'progress' => 0, 'progress_max' => 3, 'progress_text' => 'Not started'];
        if ($parent_viewing && !$predicted) {
            $st = $d['status'] === 'completed' ? 'completed' : 'in_progress';
            return ['status' => $st, 'progress' => $st === 'completed' ? 3 : 1, 'progress_max' => 3, 'gated' => true,
                    'progress_text' => 'Make your prediction on the Wheel to follow the Debate'];
        }
        if ($d['status'] === 'completed') return ['status' => 'completed', 'progress' => 3, 'progress_max' => 3, 'progress_text' => 'Completed'];
        $prompts = (array) json_decode((string) $d['prompts_json'], true);
        $answers = (array) json_decode((string) $d['answers_json'], true);
        $done    = count(array_filter($prompts, fn($p) => isset($answers[$p['prompt_key'] ?? ''])));
        if ($prompts && $done >= count($prompts)) {
            return ['status' => 'in_progress', 'progress' => 2, 'progress_max' => 3, 'progress_text' => 'Choosing their commitment'];
        }
        return ['status' => 'in_progress', 'progress' => 1, 'progress_max' => 3, 'progress_text' => 'Debating (' . $done . ' of ' . count($prompts) . ')'];
    }

    /** 5.2.0 (#18): "The Defender (Sentinel family)" from mfsd_get_personality_profile(); '' without one. Never the code. */
    public static function character_line( ?array $profile ): string {
        if ( ! $profile || empty( $profile['name'] ) || empty( $profile['family'] ) ) return '';
        return $profile['name'] . ' (' . $profile['family'] . ' family)';
    }

    /**
     * 5.5.0 (#27 spec section 6): the week to look a task's status up under. Who Am I stores answers and
     * results under its run (personality_test_week_N → N), so moving it to week 2 must not hide them.
     */
    public static function status_week(string $slug, int $week): int {
        // Who Am I: its run. A RAG: its own week (rag_week_N), wherever it sits (review S7).
        return preg_match('/^(?:personality_test_week|rag_week)_(\d+)$/', $slug, $m) ? (int) $m[1] : $week;
    }

    /** 5.6.0 (#27): weeks 1..course length, plus any week that has tasks. */
    public static function weeks_to_show(array $db_weeks, int $length): array {
        $all = array_unique(array_merge(array_map('intval', $db_weeks), range(1, max(1, $length))));
        sort($all);
        return array_values($all);
    }

    /** 5.6.0 (#27): "Week N: title" from Course Manager's week titles; "Week N" when there's no title. */
    public static function week_label(int $week, string $title): string {
        /* Same rule as Quest Log's MFSD_Quest_Log_Weeks::week_label (review S4): a typed "Week N", "Week N: …"
           or "Week N - …" prefix is replaced, never doubled. */
        $title = trim((string) preg_replace('/(*UCP)^\s*week\s*\d+(?:\s*[\p{Pd}\x{2212}]\s*\d+(?=\s*(?:[:\p{Pd}\x{2212}]|$)))?\s*(?:[:\p{Pd}\x{2212}]\s*)?/iu', '', $title));
        return $title === '' ? "Week {$week}" : "Week {$week}: {$title}";
    }

    /** 5.6.0 (#27 spec 3.8): the week to open — the first with an unfinished activity, else the last real one. */
    public static function open_week(array $progress): int {
        $last = 0;
        foreach ($progress as $week => $activities) {
            $real = array_filter((array) $activities, function ($a) { return !in_array($a['status'] ?? '', ['coming_soon', 'not_available'], true); });
            if (!$real) continue;
            $last = (int) $week;
            foreach ($real as $a) if (($a['status'] ?? '') !== 'completed') return (int) $week;
        }
        return $last ?: 1;
    }

    /** 5.6.0: week titles for the active course (Course Manager → Task Order). */
    public function get_week_titles(): array {
        $course_id = $this->get_active_course_id();
        return ($course_id && function_exists('mfsd_get_course_week_titles')) ? (array) mfsd_get_course_week_titles($course_id) : [];
    }

    /** 5.6.0: the active course's length in weeks (Course Manager), else 6. */
    private function get_course_length(): int {
        $course_id = $this->get_active_course_id();
        if (!$course_id) return 6;
        $t = $this->wpdb->prefix . 'mfsd_courses';
        if (!$this->wpdb->get_results("SHOW COLUMNS FROM {$t} LIKE 'length_weeks'")) return 6;
        return max(1, (int) $this->wpdb->get_var($this->wpdb->prepare("SELECT length_weeks FROM {$t} WHERE id = %d", $course_id)) ?: 6);
    }

    /** rag_week_N for any N (5.5.0, review S7: weeks 4–6 get the RAG details and results too). */
    public static function is_rag_slug(string $slug): bool {
        return (bool) preg_match('/^rag_week_\d+$/', $slug);
    }

    private function get_personality_test_mbti_status($student_id, $week_num = 1) {
        $answers_table = $this->wpdb->prefix . 'mfsd_ptest_answers';
        $results_table = $this->wpdb->prefix . 'mfsd_ptest_results';
        $result = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT * FROM {$results_table}
             WHERE user_id = %d AND week_num = %d AND test_type IN ('MBTI','COMBINED')
             ORDER BY id DESC LIMIT 1",
            $student_id, $week_num
        ));
        if ($result) {
            return [
                'status'        => 'completed',
                'progress'      => 12,
                'progress_max'  => 12,
                'progress_text' => 'Completed',
                // 5.2.0 (#18): the character by name and family only — no code, no DISC.
                'character'     => self::character_line( function_exists( 'mfsd_get_personality_profile' ) ? mfsd_get_personality_profile( (int) $student_id ) : null ),
                'ai_summary'    => $result->ai_summary,
            ];
        }
        $answer_count = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$answers_table}
             WHERE user_id = %d AND week_num = %d AND q_type = 'MBTI'",
            $student_id, $week_num
        ));
        if ($answer_count > 0) {
            return [
                'status'        => 'in_progress',
                'progress'      => (int) $answer_count,
                'progress_max'  => 12,
                'progress_text' => "{$answer_count} of 12 questions",
            ];
        }
        return ['status' => 'not_started', 'progress' => 0, 'progress_max' => 12, 'progress_text' => 'Not started'];
    }

    private function get_weekly_rag_status($student_id, $week_num = 1) {
        $table = $this->wpdb->prefix . 'mfsd_rag_answers';
        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$table}'") !== $table) {
            return ['status' => 'not_available', 'message' => 'Activity not yet configured'];
        }
        $answers  = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d AND week_num = %d ORDER BY question_id ASC",
            $student_id, $week_num
        ));
        $count    = count($answers);
        $expected = 10;
        if ($count == 0) {
            return ['status' => 'not_started', 'progress' => 0, 'progress_max' => $expected, 'progress_text' => 'Not started'];
        }
        $total_score = 0;
        $breakdown   = ['R' => 0, 'A' => 0, 'G' => 0];
        foreach ($answers as $a) {
            $total_score += (int) $a->score;
            if (isset($breakdown[$a->answer])) $breakdown[$a->answer]++;
        }
        $is_complete = $count >= $expected;
        $status      = $is_complete ? 'completed' : 'in_progress';
        $text        = $is_complete ? 'Completed' : "{$count} of {$expected} questions";
        // 5.1.0: Weekly RAG 8.0.0 completes a week only once the plan for next week is saved. Its stage
        // ('not_started' | 'in_progress' | 'plan' | 'completed') is the source of truth when available.
        if (function_exists('mfsd_rag_week_stage')) {
            $stage = mfsd_rag_week_stage((int) $student_id, (int) $week_num);
            if (($stage['stage'] ?? '') === 'plan') {
                $status = 'in_progress'; $count = max($count, $expected); $text = $stage['label'] ?? "Choosing next week's plan"; // 5.5.0 (review S2): "from here" in the last week
            } elseif (($stage['stage'] ?? '') === 'completed') {
                $status = 'completed'; $text = 'Completed';
            } elseif (($stage['stage'] ?? '') === 'in_progress') {
                $status = 'in_progress';
                if ($is_complete) $text = 'In progress';
            }
        }
        return [
            'status'        => $status,
            'progress'      => min($count, $expected),
            'progress_max'  => $expected,
            'progress_text' => $text,
            'answers'       => $answers,
            'total_score'   => $total_score,
            'breakdown'     => $breakdown,
        ];
    }

    private function get_super_strengths_status($student_id, $week_num = 1) {
        $players_table = $this->wpdb->prefix . 'mfsd_ss_players';
        $games_table   = $this->wpdb->prefix . 'mfsd_ss_games';
        $cards_table   = $this->wpdb->prefix . 'mfsd_ss_cards';

        if ($this->wpdb->get_var("SHOW TABLES LIKE '{$players_table}'") !== $players_table) {
            return ['status' => 'not_available', 'message' => 'Super Strengths plugin not active'];
        }

        $player = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT p.*, g.status AS game_status, g.id AS game_id
             FROM {$players_table} p
             JOIN {$games_table} g ON g.id = p.game_id
             WHERE p.user_id = %d
             ORDER BY g.created_at DESC LIMIT 1",
            $student_id
        ), ARRAY_A);

        if (!$player) {
            return ['status' => 'not_started', 'progress_text' => 'Not started'];
        }

        $game_id     = (int) $player['game_id'];
        $player_id   = (int) $player['id'];
        $all_players = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT display_name, role, submission_status
             FROM {$players_table} WHERE game_id = %d
             ORDER BY COALESCE(turn_order, id) ASC",
            $game_id
        ), ARRAY_A);

        $submitted = count(array_filter($all_players, fn($p) => $p['submission_status'] === 'submitted'));
        $total     = count($all_players);

        if (in_array($player['game_status'], ['submission', 'dealing', 'playing'])) {
            $labels = [
                'submission' => 'Writing cards — ' . $submitted . ' of ' . $total . ' submitted',
                'dealing'    => 'Dealing cards',
                'playing'    => 'Game in progress',
            ];
            return [
                'status'        => 'in_progress',
                'game_status'   => $player['game_status'],
                'progress'      => $submitted,
                'progress_max'  => $total,
                'progress_text' => $labels[$player['game_status']] ?? 'In progress',
                'all_players'   => $all_players,
            ];
        }

        if ($player['game_status'] === 'complete') {
            $received = $this->wpdb->get_results($this->wpdb->prepare(
                "SELECT c.strength_text, p.display_name AS author_name
                 FROM {$cards_table} c
                 JOIN {$players_table} p ON p.id = c.author_player_id
                 WHERE c.game_id = %d AND c.target_player_id = %d AND c.flagged = 0
                 ORDER BY c.strength_text ASC",
                $game_id, $player_id
            ), ARRAY_A);

            $cache_key  = 'mfsd_ss_ai_' . $game_id . '_' . $student_id;
            $ai_summary = get_user_meta($student_id, $cache_key, true);
            if (empty($ai_summary) && !empty($received) && class_exists('MFSD_SS_Game')) {
                $user_obj   = get_userdata($student_id);
                $name       = $user_obj ? $user_obj->display_name : 'your child';
                $ai_summary = MFSD_SS_Game::generate_strengths_summary($received, $name);
                if ($ai_summary) update_user_meta($student_id, $cache_key, $ai_summary);
            }

            return [
                'status'         => 'completed',
                'progress_text'  => 'Completed',
                'received_cards' => $received,
                'ai_summary'     => $ai_summary ?: null,
                'all_players'    => $all_players,
            ];
        }

        return ['status' => 'not_started', 'progress_text' => 'Not started'];
    }
}
