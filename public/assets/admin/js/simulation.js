function  init(dailyPrizeCounts, subCampaigns, subcampaignPrizePercentages, timeSeries, shops, filterd_shop = null, callback = null) {
    $('#table-responsive-div').on('mouseenter', 'td .prize-title-tooltip', function () {
        var $span = $(this);
        var $tooltip = $('#tooltiptext');
        var $container = $('#table-responsive-div');

        var spanOffset = $span.offset();
        var containerOffset = $container.offset();
        var containerLeft = $container.position().left;
        // Calculate relative position
        var relativeLeft = spanOffset.left - containerOffset.left + containerLeft;
        var relativeTop = spanOffset.top ;
        const subcampaing_ids = $span.data('prize-weeks');
        const prizeClass = $span.data('prize-type');
        const text = subcampaing_ids.map((subCampaignId) => {
            if (subCampaigns[subCampaignId]) {
                const subCampaign = subCampaigns[subCampaignId];
                return subCampaign.title.toUpperCase();
            }
            return '';
        }).reduce((acc, title) => {
            if (acc === '') {
                return title;
            }
            return title.length > 0 ? acc + ' | ' + title : acc;
        }, '');
        // Show and position tooltip
        var prefix = prizeClass.toLowerCase() === 'special' ? 'Base Week IS' : 'Availaible On';
        if (text === '') {
            prefix = 'Not Available';
        }
        prefix = prefix.toUpperCase();
        $tooltip.text(prefix + ' ' + text); // Optional: dynamic text
        $tooltip.removeClass();
        $tooltip.addClass(prizeClass);
        $tooltip.css({
            left: relativeLeft + 'px',
            top: relativeTop + $span.outerHeight() + 4 + 'px', // show just below the span
            display: 'block'
        });
    });

    $('#table-responsive-div').on('mouseleave', 'td .prize-title-tooltip', function () {
        $('#tooltiptext').hide();
    });
    const percentageColumns = document.querySelectorAll('.percentage-column');
    percentageColumns.forEach(column => {
        column.style.display = 'none';
    });

    const costColumns = document.querySelectorAll('.cost-column');
    costColumns.forEach(column => {
        column.style.display = 'none';
    });

    const subcampaignHeaders = document.querySelectorAll('.subcampaign-header');
    const footerCells = document.querySelectorAll('tfoot td');

    subcampaignHeaders.forEach(header => {
        const baseColspan = parseInt(header.getAttribute('data-base-colspan'), 10); // Base colspan without percentages or costs
        let adjustedColspan = baseColspan;

        header.colSpan = adjustedColspan;
    });

    function toggleColumns(event) {
        const isPercentage = document.getElementById('togglePercentage').checked;
        const isCost = document.getElementById('toggleCost').checked;
        const columns = event.target.id === 'togglePercentage' ? percentageColumns : costColumns;

        // Show or hide columns based on checkbox state
        columns.forEach(column => {
            column.style.display = event.target.checked ? '' : 'none';
        });

        // Adjust colspan for subcampaign headers based on both checkboxes
        subcampaignHeaders.forEach(header => {
            const baseColspan = parseInt(header.getAttribute('data-base-colspan'), 10); // Base colspan without percentages or costs
            let adjustedColspan = baseColspan;

            if (isPercentage) adjustedColspan += baseColspan + 2; // Add percentage columns
            if (isCost) adjustedColspan += baseColspan-1; // Add cost columns

            header.colSpan = adjustedColspan;
        });

        // Adjust colspan for footer cells
        footerCells.forEach(cell => {
            const baseColspan = parseInt(cell.getAttribute('data-base-colspan'), 10); // Base colspan without percentages or costs
            let adjustedColspan = baseColspan;

            // if (isPercentage) adjustedColspan += baseColspan + 1; // Add percentage columns
            // if (isCost) adjustedColspan += baseColspan; // Add cost columns
            //
            // cell.colSpan = adjustedColspan;
        });
    }

    document.getElementById('togglePercentage').addEventListener('change', toggleColumns);
    document.getElementById('toggleCost').addEventListener('change', toggleColumns);

    document.getElementById('toogleChart').addEventListener('change', function () {
        const chartContainer = document.getElementById('chartContainer');
        chartContainer.style.display = this.checked ? 'block' : 'none';
        chart.options.plugins.legend.display = this.checked;
    });

    var ctx = document.getElementById('filledLineChart').getContext('2d');
    var labels = Object.keys(dailyPrizeCounts); // Dates
    var data = {
        labels: labels,
        datasets: [
            ...Object.values(subCampaigns).map(subCampaign => ({
                label: subCampaign.title,
                data: labels.map(date => {
                    var currentDate = new Date(date);
                    var startDate = new Date(subCampaign.start_date);
                    var endDate = new Date(subCampaign.end_date);
                    return currentDate >= startDate && currentDate <= endDate ? 1 : null;
                }),
                borderColor: 'rgba(228,100,55,0.76)',
                backgroundColor: 'rgba(251,59,0,0.58)', // Fill color
                type: 'line', // Use bar type for timeline
                fill: true,
                barPercentage: labels.map(date => {
                    var dayData = dailyPrizeCounts[date];
                    return (dayData.special || 0) + (dayData.premium || 0) + (dayData.standard || 0);
                }).reduce((acc, curr) => acc + curr, 0),
                categoryPercentage: 1.0,
                pointRadius: 0, // Hide dots
                hidden: true,
            })),
            {
                label: 'Special',
                data: labels.map(date => dailyPrizeCounts[date].special),
                borderColor: '#FFC107',
                backgroundColor: 'rgba(255, 193, 7, 0.8)', // Fill color
                fill: true, // Enable fill
                tension: 0.4, // Smooth curve
            },
            {
                label: 'Premium',
                data: labels.map(date => dailyPrizeCounts[date].premium),
                borderColor: '#2196F3',
                backgroundColor: 'rgba(33, 150, 243, 0.5)', // Fill color
                fill: true, // Enable fill
                tension: 0.4, // Smooth curve
            },
            {
                label: 'Standard',
                data: labels.map(date => dailyPrizeCounts[date].standard),
                borderColor: '#4CAF50',
                backgroundColor: 'rgba(76, 175, 80, 0.2)', // Fill color
                fill: true, // Enable fill
                tension: 0.4, // Smooth curve
            },
            {
                label: 'Total Wins',
                data: labels.map(date => {
                    var dayData = dailyPrizeCounts[date];
                    return (dayData.special || 0) + (dayData.premium || 0) + (dayData.standard || 0);
                }),
                borderColor: '#FF5733',
                backgroundColor: 'rgba(255, 87, 51, 0.5)', // Fill color
                fill: true, // Enable fill
                tension: 0.4, // Smooth curve
                hidden: true,
            },
            {
                label: 'Wins Timeline',
                data: labels.map(date => {
                    var dayData = dailyPrizeCounts[date];
                    return (dayData.special || 0) + (dayData.premium || 0) + (dayData.standard || 0);
                }).reduce((acc, curr) => {
                    if (acc.length === 0) {
                        acc.push(curr);
                    } else {
                        acc.push(acc[acc.length - 1] + curr);
                    }
                    return acc;
                }, []),
                borderColor: '#1f4de1',
                backgroundColor: 'rgba(35,71,172,0.5)', // Fill color
                fill: true, // Enable fill
                tension: 0.4, // Smooth curve
                hidden: true,
            },
        ]
    };

    var chart = new Chart(ctx, {
        type: 'line',
        data: data,
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false, // Hide legend by default
                    position: 'top',
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Date'
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Prize Count / Campaign Timeline'
                    },
                    beginAtZero: true
                },
                y1: { // Secondary Y-axis for "Wins Timeline"
                    type: 'linear',
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Cumulative Wins'
                    },
                    grid: {
                        drawOnChartArea: false // Prevent grid lines from overlapping
                    }
                }
            }
        }
    });

    // Assign "Wins Timeline" dataset to the secondary Y-axis
    data.datasets.forEach(dataset => {
        if (dataset.label === 'Wins Timeline') {
            dataset.yAxisID = 'y1';
        }
    });
    // Color mapping based on prize type
    var colorMap = {
        "standard": "#4DAF50", // Green
        "premium": "#2196F3",  // Blue
        "special": "#fdcc53"   // Yelloww
    };

    Object.keys(subcampaignPrizePercentages).forEach(subCampaignID => {
        var pieCtx = document.getElementById(`pieChart_${subCampaignID}`).getContext('2d');
        var prizePercentages = subcampaignPrizePercentages[subCampaignID];

        var labels = Object.keys(prizePercentages);
        var data = Object.values(prizePercentages);
        var backgroundColors = labels.map(label => colorMap[label] || "#ccc"); // Fallback color if unknown label

        var pieData = {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: backgroundColors,
                hoverOffset: 4
            }]
        };

        new Chart(pieCtx, {
            type: 'pie',
            data: pieData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                var label = context.label || '';
                                var value = context.raw || 0;
                                return `${label}: ${value.toFixed(2)}%`;
                            }
                        }
                    },
                    datalabels: {
                        formatter: (value, context) => {
                            return `${value.toFixed(2)}%`;
                        },
                        color: '#fff',
                        font: {
                            weight: 'bold'
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });
    });


    // Prepare the data
    const series = timeSeries;

    const prizeIdToTitle = {};
    for (const item of series) {
        if (!prizeIdToTitle[item.prize_id]) {
            prizeIdToTitle[item.prize_id] = item.title;
        }
    }

    const allPrizeIds = Object.keys(prizeIdToTitle);

    function getScatterColorByPrizeId(id) {
        const hash = parseInt(id) * 99991;
        const hue = hash % 360;
        return `hsl(${hue}, 70%, 50%)`;
    }

    let scatterChart;
    const scatterCtx = document.getElementById('scatterChart').getContext('2d');

    function updateChart(filter) {
        const filtered = series.map((item, index) => {
            return {
                ...item,
                idx:index
            }
        }).filter(item =>
            filter === "all" || item.type === filter
        );

        const visiblePrizeIds = [
            ...new Set(filtered.map(item => item.prize_id.toString()))
        ];
        const shopsMap = shops?.reduce((acc, shop) => {
            acc[shop.id] = shop.name;
            return acc;
        }, {});

        const datasets = visiblePrizeIds.map(prize_id => {
            const points = filtered
                .filter(item => item.prize_id.toString() === prize_id)

                .map(item  => ({
                    id: item.id,
                    x: item.idx,
                    y: item.title,
                    prize_id: item.prize_id,
                    shop: shopsMap ? shopsMap[item.shop_id] : '',
                    date: item.date,
                }));

            return {
                label: prizeIdToTitle[prize_id],
                data: points,
                backgroundColor: getScatterColorByPrizeId(prize_id),
                pointRadius: 2.5
            };
        });

        if (scatterChart) scatterChart.destroy();

        scatterChart = new Chart(scatterCtx, {
            type: 'scatter',
            data: { datasets },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: ctx => `Idx: ${ctx.raw.x} | ${ctx.raw.y} | ${ctx.raw.date} | ${ctx.raw.prize_id} | shop: ${ctx.raw.shop}`,
                        }
                    },
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true
                        }
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Wins Index'
                        },
                        ticks: {
                            precision: 0
                        }
                    },
                    y: {
                        type: 'category',
                        title: {
                            display: true,
                            text: 'Prize Title'
                        },
                        labels: [...new Set(series.map(s => s.title))]
                    }
                }
            }
        });
    }

    document.getElementById('typeFilter').addEventListener('change', e => {
        updateChart(e.target.value);
    });

    updateChart('all');
    if (callback) {
        callback();
    }
}
