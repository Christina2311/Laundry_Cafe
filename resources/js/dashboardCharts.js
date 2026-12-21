/** Hover details for the revenue bars and the best sellers donut. */
export default function dashboardCharts(config) {
    return {
        bars: config.bars || [],
        items: config.items || [],
        current: config.current || '',
        hoveredDay: null,
        hoveredSlice: null,

        get activeDay() {
            return this.hoveredDay === null ? null : this.bars[this.hoveredDay] || null;
        },

        get activeSliceData() {
            return this.hoveredSlice === null ? null : this.items[this.hoveredSlice] || null;
        },
    };
}
