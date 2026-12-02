import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import 't_card.dart';

/// Bars for a `[{day, total}]` series (bookings or revenue per day).
class DailyBarChart extends StatelessWidget {
  const DailyBarChart({super.key, required this.points, this.color = AppColors.primary});

  final List<Map<String, dynamic>> points;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final values = [for (final p in points) (asNum(p['total']) ?? 0).toDouble()];
    final maxY = values.isEmpty ? 1.0 : values.reduce((a, b) => a > b ? a : b);
    return TCard(
      child: SizedBox(
        height: 150,
        child: BarChart(
          BarChartData(
            maxY: maxY <= 0 ? 1 : maxY * 1.15,
            gridData: const FlGridData(show: false),
            borderData: FlBorderData(show: false),
            titlesData: FlTitlesData(
              leftTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
              rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
              topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
              bottomTitles: AxisTitles(
                sideTitles: SideTitles(
                  showTitles: true,
                  reservedSize: 22,
                  getTitlesWidget: (value, meta) {
                    final i = value.toInt();
                    if (i < 0 || i >= points.length) return const SizedBox.shrink();
                    // Label only the first, last and a few in between.
                    final step = (points.length / 4).ceil().clamp(1, 1000);
                    if (i != points.length - 1 && i % step != 0) return const SizedBox.shrink();
                    final day = '${points[i]['day'] ?? ''}';
                    return Text(day.length >= 10 ? day.substring(5) : day,
                        style: const TextStyle(fontSize: 9, color: AppColors.textSecondary));
                  },
                ),
              ),
            ),
            barGroups: [
              for (var i = 0; i < values.length; i++)
                BarChartGroupData(x: i, barRods: [
                  BarChartRodData(toY: values[i], color: color, width: values.length > 20 ? 4 : 10, borderRadius: BorderRadius.circular(2)),
                ]),
            ],
          ),
        ),
      ),
    );
  }
}

/// Per-currency series (`{AED: [{day,total}]}`) — sent as `[]` when empty.
Map<String, List<Map<String, dynamic>>> currencySeries(Object? raw) {
  final m = asMap(raw);
  return {for (final e in m.entries) e.key: asMapList(e.value)};
}
