<?php
    $months = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
    $month_wise_income = array_fill(0, 12, 0);

    $year_start = strtotime(date('Y-01-01 00:00:00'));
    $year_end = strtotime(date('Y-12-31 23:59:59'));

    $this->db->select('admin_revenue, date_added');
    $this->db->where('date_added >=', $year_start);
    $this->db->where('date_added <=', $year_end);
    $payments = $this->db->get('payment')->result_array();

    foreach ($payments as $payment) {
        if (!empty($payment['date_added'])) {
            $m_idx = (int) date('n', (int) $payment['date_added']) - 1;
            if ($m_idx >= 0 && $m_idx < 12) {
                $month_wise_income[$m_idx] += (float) $payment['admin_revenue'];
            }
        }
    }

    $status_wise_courses = $this->crud_model->get_status_wise_courses();
    $number_of_active_course = $status_wise_courses['active']->num_rows();
    $number_of_pending_course = $status_wise_courses['pending']->num_rows();
?>

<script type="text/javascript">
! function(o) {
    "use strict";
    var t = function() {
        this.$body = o("body"), this.charts = []
    };
    t.prototype.respChart = function(r, a, n, e) {
        Chart.defaults.global.defaultFontColor = "#8391a2";
        Chart.defaults.scale.gridLines.color = "rgba(0,0,0,0.05)";
        var i = r.get(0).getContext("2d"),
            s = o(r).parent();
        return function() {
            var t;
            r.attr("width", o(s).width());
            switch (a) {
                case "Line":
                    t = new Chart(i, {
                        type: "line",
                        data: n,
                        options: e
                    });
                    break;
                case "Doughnut":
                    t = new Chart(i, {
                        type: "doughnut",
                        data: n,
                        options: e
                    });
            }
            return t
        }()
    }, t.prototype.initCharts = function() {
        var t = [];
        if (0 < o("#task-area-chart").length) {
            t.push(this.respChart(o("#task-area-chart"), "Line", {
                labels: [
                    <?php foreach ($months as $month): ?>
                    "<?php echo ucfirst(substr($month, 0, 3)); ?>",
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: "<?php echo get_phrase('this_year'); ?>",
                    backgroundColor: "rgba(99, 102, 241, 0.18)",
                    borderColor: "#4f46e5",
                    borderWidth: 2,
                    pointBackgroundColor: "#4f46e5",
                    pointRadius: 3,
                    lineTension: 0.35,
                    data: [
                        <?php foreach ($month_wise_income as $income): ?>
                        <?php echo (float) $income; ?>,
                        <?php endforeach; ?>
                    ]
                }]
            }, {
                maintainAspectRatio: !1,
                legend: {
                    display: !1
                },
                tooltips: {
                    intersect: !1
                },
                hover: {
                    intersect: !0
                },
                plugins: {
                    filler: {
                        propagate: !1
                    }
                },
                scales: {
                    xAxes: [{
                        gridLines: {
                            color: "rgba(0,0,0,0.04)"
                        }
                    }],
                    yAxes: [{
                        ticks: {
                            beginAtZero: !0,
                            suggestedMax: 100
                        },
                        gridLines: {
                            color: "rgba(0,0,0,0.05)",
                            zeroLineColor: "rgba(0,0,0,0.08)"
                        }
                    }]
                }
            }))
        }
        if (0 < o("#project-status-chart").length) {
            t.push(this.respChart(o("#project-status-chart"), "Doughnut", {
                labels: ["<?php echo get_phrase('active_course'); ?>", "<?php echo get_phrase('pending_course'); ?>"],
                datasets: [{
                    data: [<?php echo (int) $number_of_active_course; ?>, <?php echo (int) $number_of_pending_course; ?>],
                    backgroundColor: ["#0acf97", "#f59e0b"],
                    borderColor: "transparent",
                    borderWidth: "2"
                }]
            }, {
                maintainAspectRatio: !1,
                cutoutPercentage: 78,
                legend: {
                    display: !1
                }
            }))
        }
        return t
    }, t.prototype.init = function() {
        var r = this;
        Chart.defaults.global.defaultFontFamily = '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif';
        r.charts = this.initCharts();
        o(window).on("resize", function() {
            o.each(r.charts, function(t, r) {
                try {
                    r.destroy()
                } catch (t) {}
            });
            r.charts = r.initCharts();
        })
    }, o.ChartJs = new t, o.ChartJs.Constructor = t
}(window.jQuery),
function() {
    "use strict";
    window.jQuery.ChartJs.init()
}();
</script>
