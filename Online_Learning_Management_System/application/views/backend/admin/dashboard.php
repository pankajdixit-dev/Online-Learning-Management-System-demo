<?php
    $status_wise_courses = $this->crud_model->get_status_wise_courses();
    $active_courses_count = $status_wise_courses['active']->num_rows();
    $pending_courses_count = $status_wise_courses['pending']->num_rows();
    $draft_courses_count = $status_wise_courses['draft']->num_rows();
    $number_of_courses = $pending_courses_count + $active_courses_count;
    $number_of_lessons = $this->crud_model->get_lessons()->num_rows();
    $number_of_enrolment = $this->crud_model->enrol_history()->num_rows();
    $number_of_students = $this->user_model->get_user()->num_rows();
    $number_of_categories = $this->crud_model->get_categories()->num_rows();

    $year_start = strtotime(date('Y-01-01 00:00:00'));
    $year_end = strtotime(date('Y-12-31 23:59:59'));
    $this->db->select('admin_revenue, date_added');
    $this->db->where('date_added >=', $year_start);
    $this->db->where('date_added <=', $year_end);
    $year_payments = $this->db->get('payment')->result_array();
    $yearly_total_revenue = 0;
    foreach ($year_payments as $yp) {
        $yearly_total_revenue += (float) $yp['admin_revenue'];
    }

    $admin_user = $this->user_model->get_all_user($this->session->userdata('user_id'))->row_array();
    $admin_display_name = trim(($admin_user['first_name'] ?? 'Admin').' '.($admin_user['last_name'] ?? ''));

    $this->db->order_by('id', 'desc');
    $this->db->limit(5);
    $recent_courses = $this->db->get('course')->result_array();
?>

<style>
    .olms-hero-card {
        background: linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #3b82f6 100%);
        color: #ffffff;
        border: none;
        border-radius: 10px;
    }
    .olms-hero-card .text-muted-light {
        color: rgba(255, 255, 255, 0.84);
    }
    .olms-kpi-card {
        border: 1px solid #eef2f7;
        border-radius: 10px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .olms-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(31, 45, 61, 0.08);
    }
    .olms-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }
    .olms-panel-card {
        border: 1px solid #eef2f7;
        border-radius: 10px;
    }
    .olms-empty-state {
        padding: 32px 16px;
        text-align: center;
        color: #6c757d;
    }
    .olms-empty-state i {
        font-size: 36px;
        color: #adb5bd;
        display: block;
        margin-bottom: 10px;
    }
    .olms-checklist-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 12px;
        border: 1px solid #eef2f7;
        border-radius: 8px;
        margin-bottom: 10px;
        background: #fafbfe;
    }
</style>

<!-- Welcome Hero & Quick Actions -->
<div class="row">
    <div class="col-xl-12">
        <div class="card olms-hero-card mb-3">
            <div class="card-body py-3 px-4">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                    <div class="mb-3 mb-md-0">
                        <span class="badge badge-light text-primary mb-2 px-2 py-1">
                            <i class="mdi mdi-shield-check mr-1"></i><?php echo get_phrase('admin_dashboard'); ?>
                        </span>
                        <h3 class="mb-1 text-white font-weight-bold">
                            <?php echo get_phrase('welcome'); ?>, <?php echo html_escape(ucwords($admin_display_name)); ?>
                        </h3>
                        <p class="mb-0 text-muted-light font-14">
                            <?php echo date('l, d M Y'); ?> &bull; Manage courses, categories, students, enrolments, and revenue.
                        </p>
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        <a href="<?php echo site_url('admin/category_form/add_category'); ?>" class="btn btn-light btn-sm font-weight-semibold text-primary">
                            <i class="mdi mdi-plus-circle mr-1"></i><?php echo get_phrase('add_category'); ?>
                        </a>
                        <a href="<?php echo site_url('admin/course_form/add_course'); ?>" class="btn btn-light btn-sm font-weight-semibold text-primary">
                            <i class="mdi mdi-book-plus mr-1"></i><?php echo get_phrase('add_course'); ?>
                        </a>
                        <a href="<?php echo site_url('admin/user_form/add_user_form'); ?>" class="btn btn-outline-light btn-sm">
                            <i class="mdi mdi-account-plus mr-1"></i><?php echo get_phrase('add_student'); ?>
                        </a>
                        <a href="<?php echo site_url('admin/enrol_student'); ?>" class="btn btn-outline-light btn-sm">
                            <i class="mdi mdi-account-check mr-1"></i><?php echo get_phrase('enrol_a_student'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row">
    <div class="col-sm-6 col-xl-3">
        <a href="<?php echo site_url('admin/courses'); ?>" class="text-decoration-none">
            <div class="card olms-kpi-card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted font-13 text-uppercase font-weight-semibold mb-1"><?php echo get_phrase('total_courses'); ?></p>
                            <h2 class="mb-1 text-dark font-weight-bold"><?php echo $number_of_courses; ?></h2>
                            <span class="text-muted font-12">Active: <?php echo $active_courses_count; ?> &bull; Pending: <?php echo $pending_courses_count; ?></span>
                        </div>
                        <div class="olms-kpi-icon" style="background: rgba(99, 102, 241, 0.12); color: #4f46e5;">
                            <i class="dripicons-archive"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?php echo site_url('admin/courses'); ?>" class="text-decoration-none">
            <div class="card olms-kpi-card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted font-13 text-uppercase font-weight-semibold mb-1"><?php echo get_phrase('total_lessons'); ?></p>
                            <h2 class="mb-1 text-dark font-weight-bold"><?php echo $number_of_lessons; ?></h2>
                            <span class="text-muted font-12">Videos, PDFs &amp; quizzes</span>
                        </div>
                        <div class="olms-kpi-icon" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                            <i class="dripicons-camcorder"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?php echo site_url('admin/enrol_history'); ?>" class="text-decoration-none">
            <div class="card olms-kpi-card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted font-13 text-uppercase font-weight-semibold mb-1"><?php echo get_phrase('total_enrollment'); ?></p>
                            <h2 class="mb-1 text-dark font-weight-bold"><?php echo $number_of_enrolment; ?></h2>
                            <span class="text-muted font-12">Total course enrolments</span>
                        </div>
                        <div class="olms-kpi-icon" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                            <i class="dripicons-network-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="<?php echo site_url('admin/users'); ?>" class="text-decoration-none">
            <div class="card olms-kpi-card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted font-13 text-uppercase font-weight-semibold mb-1"><?php echo get_phrase('students'); ?></p>
                            <h2 class="mb-1 text-dark font-weight-bold"><?php echo $number_of_students; ?></h2>
                            <span class="text-muted font-12">Registered learners</span>
                        </div>
                        <div class="olms-kpi-icon" style="background: rgba(245, 158, 11, 0.14); color: #d97706;">
                            <i class="dripicons-user-group"></i>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Revenue Chart + Course Overview -->
<div class="row">
    <div class="col-xl-8">
        <div class="card olms-panel-card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h4 class="header-title mb-1"><?php echo get_phrase('admin_revenue_this_year'); ?> (<?php echo date('Y'); ?>)</h4>
                        <p class="text-muted font-13 mb-0">Monthly revenue trend across course sales</p>
                    </div>
                    <span class="badge badge-primary px-3 py-2 font-13">
                        <?php echo get_phrase('total'); ?>: <?php echo currency($yearly_total_revenue > 0 ? $yearly_total_revenue : '0'); ?>
                    </span>
                </div>

                <div class="mt-2 chartjs-chart position-relative" style="height: 290px;">
                    <canvas id="task-area-chart"></canvas>
                    <?php if ($yearly_total_revenue <= 0): ?>
                        <div style="position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%); pointer-events: none;">
                            <span class="badge badge-light border px-3 py-2 text-muted font-13 shadow-sm">
                                <i class="mdi mdi-chart-line mr-1 text-primary"></i>
                                No paid enrolments recorded yet in <?php echo date('Y'); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card olms-panel-card mb-3">
            <div class="card-body">
                <h4 class="header-title mb-1"><?php echo get_phrase('course_overview'); ?></h4>
                <p class="text-muted font-13 mb-3">Published vs pending courses</p>

                <?php if ($number_of_courses > 0): ?>
                    <div class="my-3 chartjs-chart" style="height: 195px;">
                        <canvas id="project-status-chart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="olms-empty-state" style="padding: 36px 12px;">
                        <i class="mdi mdi-book-open-page-variant"></i>
                        <p class="mb-2 font-weight-semibold text-dark">No courses published yet</p>
                        <p class="font-13 mb-3">Add your first course to see the active/pending breakdown here.</p>
                        <a href="<?php echo site_url('admin/course_form/add_course'); ?>" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-plus mr-1"></i><?php echo get_phrase('add_course'); ?>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="row text-center mt-2 pt-2 border-top">
                    <div class="col-6">
                        <i class="mdi mdi-trending-up text-success h4"></i>
                        <h4 class="font-weight-bold mb-0"><?php echo $active_courses_count; ?></h4>
                        <p class="text-muted font-13 mb-0"><?php echo get_phrase('active_courses'); ?></p>
                    </div>
                    <div class="col-6 border-left">
                        <i class="mdi mdi-clock-outline text-warning h4"></i>
                        <h4 class="font-weight-bold mb-0"><?php echo $pending_courses_count; ?></h4>
                        <p class="text-muted font-13 mb-0"><?php echo get_phrase('pending_courses'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Courses / Quick Setup + Unpaid Instructor Revenues -->
<div class="row">
    <div class="col-xl-6">
        <div class="card olms-panel-card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h4 class="header-title mb-0">
                        <?php echo !empty($recent_courses) ? 'Recent Courses' : 'Quick Start Setup'; ?>
                    </h4>
                    <a href="<?php echo site_url('admin/courses'); ?>" class="font-13">View all &rarr;</a>
                </div>

                <?php if (!empty($recent_courses)): ?>
                    <div class="table-responsive">
                        <table class="table table-centered table-hover mb-0">
                            <tbody>
                                <?php foreach ($recent_courses as $rc): ?>
                                    <tr>
                                        <td>
                                            <h5 class="font-14 my-1">
                                                <a href="<?php echo site_url('admin/course_form/course_edit/'.$rc['id']); ?>" class="text-dark">
                                                    <?php echo html_escape($rc['title']); ?>
                                                </a>
                                            </h5>
                                            <span class="text-muted font-12"><?php echo ucfirst($rc['level'] ?: 'beginner'); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($rc['status'] == 'active'): ?>
                                                <span class="badge badge-success-lighten">Active</span>
                                            <?php elseif ($rc['status'] == 'pending'): ?>
                                                <span class="badge badge-warning-lighten">Pending</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary-lighten"><?php echo ucfirst($rc['status'] ?: 'draft'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right font-weight-semibold">
                                            <?php if (!empty($rc['is_free_course']) && $rc['is_free_course'] == 1): ?>
                                                <span class="text-success"><?php echo get_phrase('free'); ?></span>
                                            <?php else: ?>
                                                <?php echo currency($rc['discount_flag'] == 1 ? $rc['discounted_price'] : ($rc['price'] ?: '0')); ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="olms-checklist-item">
                        <div>
                            <strong class="text-dark d-block">1. Create Course Categories</strong>
                            <small class="text-muted">Organize courses into topics (<?php echo $number_of_categories; ?> added)</small>
                        </div>
                        <a href="<?php echo site_url('admin/category_form/add_category'); ?>" class="btn btn-sm btn-outline-primary">Add</a>
                    </div>
                    <div class="olms-checklist-item">
                        <div>
                            <strong class="text-dark d-block">2. Publish Your First Course</strong>
                            <small class="text-muted">Add title, curriculum sections, and video lessons</small>
                        </div>
                        <a href="<?php echo site_url('admin/course_form/add_course'); ?>" class="btn btn-sm btn-outline-primary">Create</a>
                    </div>
                    <div class="olms-checklist-item">
                        <div>
                            <strong class="text-dark d-block">3. Add or Enrol Students</strong>
                            <small class="text-muted">Register learners or enrol them manually</small>
                        </div>
                        <a href="<?php echo site_url('admin/user_form/add_user_form'); ?>" class="btn btn-sm btn-outline-primary">Add</a>
                    </div>
                    <div class="olms-checklist-item mb-0">
                        <div>
                            <strong class="text-dark d-block">4. Configure Website &amp; Payment Settings</strong>
                            <small class="text-muted">Set branding, currency, PayPal, or Stripe keys</small>
                        </div>
                        <a href="<?php echo site_url('admin/system_settings'); ?>" class="btn btn-sm btn-outline-primary">Configure</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card olms-panel-card mb-3" id="unpaid-instructor-revenue">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h4 class="header-title mb-0"><?php echo get_phrase('unpaid_instructor_revenues'); ?></h4>
                    <a href="<?php echo site_url('admin/instructor_revenue'); ?>" class="font-13" id="go-to-instructor-revenue">
                        View report &rarr;
                    </a>
                </div>

                <?php
                    $this->db->where('instructor_payment_status', 0);
                    $this->db->where('instructor_revenue >', 0);
                    $unpaid_instructor_revenues = $this->db->get('payment')->result_array();
                ?>

                <?php if (!empty($unpaid_instructor_revenues)): ?>
                    <div class="table-responsive">
                        <table class="table table-centered table-hover mb-0">
                            <tbody>
                                <?php foreach ($unpaid_instructor_revenues as $row):
                                    $course_details = $this->crud_model->get_course_by_id($row['course_id'])->row_array();
                                    if (!$course_details) continue;
                                    $instructor_details = $this->user_model->get_all_user($course_details['user_id'])->row_array();
                                ?>
                                <tr>
                                    <td>
                                        <h5 class="font-14 my-1">
                                            <a href="<?php echo site_url('home/course/'.slugify($course_details['title']).'/'.$course_details['id']) ?>" class="text-body" target="_blank">
                                                <?php echo html_escape($course_details['title']); ?>
                                            </a>
                                        </h5>
                                        <span class="text-muted font-12"><?php echo get_phrase('course_title'); ?></span>
                                    </td>
                                    <td>
                                        <h5 class="font-14 my-1 text-body">
                                            <?php echo html_escape(($instructor_details['first_name'] ?? '').' '.($instructor_details['last_name'] ?? '')); ?>
                                        </h5>
                                        <small class="text-muted font-12"><?php echo html_escape($instructor_details['email'] ?? ''); ?></small>
                                    </td>
                                    <td class="text-right">
                                        <h5 class="font-14 my-1 text-dark"><?php echo currency($row['instructor_revenue']); ?></h5>
                                        <small class="text-muted font-12"><?php echo get_phrase('instructor_revenue'); ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="olms-empty-state">
                        <i class="mdi mdi-check-circle-outline text-success"></i>
                        <p class="mb-1 font-weight-semibold text-dark">All instructor payouts are up to date</p>
                        <p class="font-13 mb-0">Pending instructor revenue payouts from paid enrolments will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
