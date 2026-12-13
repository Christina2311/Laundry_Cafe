export default function dashboardCharts(config) {
    const todayCount = Number(config.todayCount || 0);
    const weekCount = Number(config.weekCount || 0);
    const allCount = Number(config.allCount || 0);

    const weekRevMax = Number(config.weekRevMax || 0);
    const allRevTotal = Number(config.allRevTotal || 0);

    const days = config.days || [];
    const months = config.months || [];
    const todayItems = config.todayItems || [];
    const weekItems = config.weekItems || [];
    const allItems = config.allItems || [];

    const initialRange =
        todayCount > 0 ? 'today' : weekCount > 0 ? 'week' : allCount > 0 ? 'all' : 'today';

    const initialRevRange =
        weekRevMax > 0 ? 'week' : allRevTotal > 0 ? 'all' : 'week';

    return {
        days,
        months,
        todayItems,
        weekItems,
        allItems,
        revenueRange: initialRevRange,
        hoveredDay: null,
        productRange: initialRange,
        hoveredSlice: null,

        get activeDay() {
            if (this.hoveredDay === null) return null;
            const list = this.revenueRange === 'all' ? this.months : this.days;
            return list[this.hoveredDay] || null;
        },

        get activeSliceData() {
            if (this.hoveredSlice === null) return null;
            const list =
                this.productRange === 'all'
                    ? this.allItems
                    : this.productRange === 'week'
                        ? this.weekItems
                        : this.todayItems;
            return list[this.hoveredSlice] || null;
        },
    };
}
