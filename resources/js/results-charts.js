document.addEventListener('alpine:init', () => {
    Alpine.data('resultsDistributionChart', (config = {}) => ({
        chart: null,
        labels: Array.isArray(config.labels) ? config.labels : [],
        series: Array.isArray(config.series) ? config.series.map(Number) : [],
        total: Number(config.total ?? 0),
        color: config.color ?? '#0B5D4B',
        seriesName: config.seriesName ?? 'Trabalhos',

        async init() {
            if (this.labels.length === 0 || !this.$refs.chart) {
                return;
            }

            const { default: ApexCharts } = await import('apexcharts');

            if (!this.$refs.chart || !this.$refs.chart.isConnected) {
                return;
            }

            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }

            const total = this.total > 0
                ? this.total
                : this.series.reduce((sum, count) => sum + count, 0);

            const options = {
                chart: {
                    type: 'bar',
                    height: Math.max(240, this.labels.length * 44 + 64),
                    fontFamily: 'Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif',
                    toolbar: { show: false },
                    animations: { speed: 300 },
                },
                series: [
                    {
                        name: this.seriesName,
                        data: this.series,
                    },
                ],
                colors: [this.color],
                plotOptions: {
                    bar: {
                        horizontal: true,
                        borderRadius: 6,
                        barHeight: '62%',
                        dataLabels: {
                            position: 'top',
                        },
                    },
                },
                dataLabels: {
                    enabled: true,
                    textAnchor: 'start',
                    offsetX: 8,
                    style: {
                        fontSize: '12px',
                        fontWeight: 600,
                        colors: ['#102132'],
                    },
                    formatter: (value) => String(value),
                },
                xaxis: {
                    categories: this.labels,
                    decimalsInFloat: 0,
                    forceNiceScale: true,
                    labels: {
                        style: {
                            colors: '#4B5E71',
                            fontSize: '12px',
                        },
                    },
                    axisBorder: {
                        color: '#D8E1E8',
                    },
                    axisTicks: {
                        color: '#D8E1E8',
                    },
                },
                yaxis: {
                    labels: {
                        maxWidth: 200,
                        style: {
                            colors: '#102132',
                            fontSize: '12px',
                            fontWeight: 500,
                        },
                    },
                },
                grid: {
                    borderColor: '#D8E1E8',
                    strokeDashArray: 4,
                    xaxis: {
                        lines: { show: true },
                    },
                    yaxis: {
                        lines: { show: false },
                    },
                    padding: {
                        right: 28,
                    },
                },
                tooltip: {
                    y: {
                        formatter: (value) => {
                            const count = Number(value);
                            const noun = count === 1 ? 'trabalho' : 'trabalhos';
                            const percent = total > 0
                                ? ((count / total) * 100).toLocaleString('pt-BR', {
                                    minimumFractionDigits: 1,
                                    maximumFractionDigits: 1,
                                })
                                : '0,0';

                            return `${count} ${noun} (${percent}%)`;
                        },
                    },
                },
                responsive: [
                    {
                        breakpoint: 640,
                        options: {
                            yaxis: {
                                labels: {
                                    maxWidth: 130,
                                },
                            },
                        },
                    },
                ],
            };

            this.chart = new ApexCharts(this.$refs.chart, options);
            await this.chart.render();
        },

        destroy() {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
        },
    }));
});
