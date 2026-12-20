<template>
  <LoadingComponent :props="loading" />
  <div class="col-12 xl:col-6">
    <div class="db-card">
      <div class="db-card-header">
        <h3 class="db-card-title">{{ $t('label.order_stats') }}</h3>
        <div class="flex flex-wrap items-center justify-center sm:justify-end gap-3">
          <select v-model="metric" @change="renderChart" class="db-field-control !w-auto min-w-[160px] cursor-pointer">
            <option value="count">{{ $t('label.number_of_orders') }}</option>
            <option value="amount">{{ $t('label.total_amount') }}</option>
          </select>
          <div id="customer-range" class="cursor-pointer flex items-center gap-3 custom-datepicker">
            <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false" @update:modelValue="customerStates"
              v-model="date" range :preset-ranges="presetRanges">
              <template #yearly="{ label, range, presetDateRange }">
                <span @click="presetDateRange(range)">{{ label }}</span>
              </template>
            </Datepicker>
            <i class="lab lab-calendar lab-font-size-24 lab-color-pink"></i>
          </div>
        </div>
      </div>
      <div class="db-card-body">
        <div id="column-chart"></div>
      </div>
    </div>
  </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import { endOfMonth, endOfYear, startOfMonth, startOfYear, subMonths, subYears } from 'date-fns';

export default {
  name: "CustomerStatsComponent",
  components: { LoadingComponent, Datepicker },
  data() {
    return {
      loading: {
        isActive: false,
      },
      metric: "count",
      chart: null,
      chartData: null,
      date: null,
      first_date: null,
      last_date: null,
      presetRanges: [
        { label: 'Today', range: [new Date(), new Date()] },
        { label: 'This month', range: [startOfMonth(new Date()), endOfMonth(new Date())] },
        {
          label: 'Last month',
          range: [startOfMonth(subMonths(new Date(), 1)), endOfMonth(subMonths(new Date(), 1))],
        },
        { label: 'This year', range: [startOfYear(new Date()), endOfYear(new Date())] },
        {
          label: 'Last year',
          range: [startOfYear(subYears(new Date(), 1)), endOfYear(subYears(new Date(), 1))]
        },
      ]
    };
  },
  mounted() {
    const date = new Date();
    const startDate = new Date(date.getFullYear(), date.getMonth(), 1);
    const endDate = new Date(date.getFullYear(), date.getMonth() + 1, 0);
    this.date = [startDate, endDate];
    this.customerStates();
  },
  beforeUnmount() {
    if (this.chart) {
      this.chart.destroy();
      this.chart = null;
    }
  },
  methods: {
    customerStates: function (e) {
      let date = {
        first_date: '',
        last_date: '',
      };
      if (e) {
        this.first_date = e[0];
        this.last_date = e[1];
        date.first_date = e[0];
        date.last_date = e[1];
      }

      this.loading.isActive = true;

      this.$store.dispatch("dashboard/customerStates", date).then((res) => {
        this.chartData = res.data.data;
        this.renderChart();
        this.loading.isActive = false;
      }).catch(() => {
        this.loading.isActive = false;
      });
    },
    renderChart: function () {
      if (!this.chartData) {
        return;
      }

      const isAmount = this.metric === "amount";
      const seriesData = (isAmount
        ? (this.chartData.total_amounts || [])
        : (this.chartData.total_orders || this.chartData.total_customers || [])
      ).map((value) => Number(value) || 0);
      const seriesName = isAmount ? this.$t('label.total_amount') : this.$t('label.number_of_orders');
      const seriesMax = Math.max(...seriesData, 0);

      const options = {
        series: [{
          name: seriesName,
          data: seriesData,
        }],
        chart: {
          type: 'bar',
          height: 300,
          parentHeightOffset: 0,
          zoom: { enabled: false },
          toolbar: { show: false },
        },
        plotOptions: {
          bar: {
            horizontal: false,
            columnWidth: '40%',
            endingShape: 'rounded'
          },
        },
        stroke: {
          show: true,
          width: 2,
          colors: ['#567DFF']
        },
        xaxis: {
          categories: this.chartData.times,
        },
        fill: {
          opacity: 1
        },
        tooltip: {
          style: {
            fontSize: '14px',
            fontFamily: 'inherit',
          },
          y: {
            formatter: function (value) {
              if (isAmount) {
                return '₼' + Number(value).toFixed(2);
              }
              return String(Math.round(Number(value)));
            }
          }
        },
        colors: ['#567DFF'],
        grid: { show: false, },
        yaxis: {
          show: true,
          min: 0,
          max: seriesMax > 0 ? undefined : 1,
          forceNiceScale: true,
          labels: {
            formatter: function (value) {
              if (!Number.isFinite(value)) {
                return isAmount ? '₼0' : '0';
              }
              if (isAmount) {
                return '₼' + Number(value).toFixed(0);
              }
              return String(Math.round(Number(value)));
            }
          }
        },
        dataLabels: { enabled: false },
      };

      if (this.chart) {
        this.chart.destroy();
        this.chart = null;
      }

      this.chart = new ApexCharts(document.querySelector("#column-chart"), options);
      this.chart.render();
    },
  },
}
</script>
