import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/models/assignment.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/primary_button.dart';
import '../../shared/widgets/skeleton_list.dart';
import '../../shared/widgets/sticky_action_bar.dart';
import '../../shared/widgets/status_chip.dart';
import 'assignments_provider.dart';
import 'widgets/cod_collection_sheet.dart';
import 'widgets/fail_reason_sheet.dart';
import 'widgets/otp_entry_sheet.dart';

class AssignmentDetailScreen extends ConsumerStatefulWidget {
  final String assignmentId;

  const AssignmentDetailScreen({super.key, required this.assignmentId});

  @override
  ConsumerState<AssignmentDetailScreen> createState() => _AssignmentDetailScreenState();
}

class _AssignmentDetailScreenState extends ConsumerState<AssignmentDetailScreen> {
  bool _busy = false;

  Future<void> _run(Future<void> Function() action, {String? failureFallback}) async {
    setState(() => _busy = true);
    try {
      await action();
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(failureFallback ?? context.l10n.errorGeneric)));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _accept() => _run(() => ref.read(assignmentDetailProvider(widget.assignmentId).notifier).accept());

  Future<void> _pickUp() =>
      _run(() => ref.read(assignmentDetailProvider(widget.assignmentId).notifier).markPickedUp());

  Future<void> _confirmDelivery(Assignment assignment) async {
    String? otpError;
    int? remaining;
    String? verifiedOtp;

    while (true) {
      final otp = await showOtpEntrySheet(context, errorMessage: otpError, remainingAttempts: remaining);
      if (otp == null || !mounted) return;

      try {
        await ref.read(assignmentDetailProvider(widget.assignmentId).notifier).verifyOtp(otp);
        verifiedOtp = otp;
        break;
      } on ApiException catch (e) {
        if (e.isOtpLocked) {
          if (mounted) {
            ScaffoldMessenger.of(context)
                .showSnackBar(SnackBar(content: Text(e.message), backgroundColor: AppTheme.danger));
          }
          return;
        }
        otpError = e.message;
        remaining = e.remainingOtpAttempts;
        continue;
      }
    }

    if (!mounted) return;

    num? codAmountCollected;
    String? discrepancyNote;

    if (assignment.isCod) {
      final expected = assignment.effectiveCodAmount ?? 0;
      final result = await showCodCollectionSheet(
        context,
        expectedAmount: expected,
        currency: assignment.currency ?? 'AED',
      );
      if (result == null) return;
      codAmountCollected = result.amountCollected;
      discrepancyNote = result.discrepancyNote;
    }

    final picked = await ImagePicker().pickImage(source: ImageSource.camera, imageQuality: 80);
    if (picked == null) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(context.l10n.proofPhotoRequired)));
      }
      return;
    }
    final proofImage = File(picked.path);

    Future<void> submit(String? note) => _run(() async {
          try {
            await ref.read(assignmentDetailProvider(widget.assignmentId).notifier).deliver(
                  otpCode: verifiedOtp!,
                  proofImage: proofImage,
                  codAmountCollected: codAmountCollected,
                  discrepancyNote: note ?? discrepancyNote,
                );
          } on ApiException catch (e) {
            if (e.requiresDiscrepancyNote && mounted) {
              final result = await showCodCollectionSheet(
                context,
                expectedAmount: assignment.effectiveCodAmount ?? 0,
                currency: assignment.currency ?? 'AED',
                forceDiscrepancyNote: true,
              );
              if (result != null) {
                codAmountCollected = result.amountCollected;
                await submit(result.discrepancyNote);
              }
              return;
            }
            rethrow;
          }
        });

    await submit(discrepancyNote);
  }

  Future<void> _markFailed() async {
    final result = await showFailReasonSheet(context);
    if (result == null) return;
    await _run(() => ref.read(assignmentDetailProvider(widget.assignmentId).notifier).fail(
          failureReason: result.failureReason,
          failureNotes: result.failureNotes,
          customerRejectionReason: result.customerRejectionReason,
        ));
  }

  Future<void> _call(String? phone) async {
    if (phone == null) return;
    final uri = Uri(scheme: 'tel', path: phone);
    if (await canLaunchUrl(uri)) await launchUrl(uri);
  }

  /// Opens the drop-off in the device's maps app (coordinates when known,
  /// otherwise the formatted address). Read-only: no API call, no state change.
  Uri? _mapsUri(Assignment assignment) {
    final lat = assignment.fullAddress?.latitude ?? assignment.latitude;
    final lng = assignment.fullAddress?.longitude ?? assignment.longitude;
    if (lat != null && lng != null) {
      return Uri.https('www.google.com', '/maps/search/', {'api': '1', 'query': '$lat,$lng'});
    }
    final address = assignment.fullAddress?.formatted ?? assignment.deliveryAddressLine;
    if (address == null || address.trim().isEmpty) return null;
    return Uri.https('www.google.com', '/maps/search/', {'api': '1', 'query': address});
  }

  Future<void> _openMaps(Uri uri) async {
    var opened = false;
    try {
      opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      opened = false;
    }
    if (!opened && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(context.l10n.errorGeneric)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final assignmentAsync = ref.watch(assignmentDetailProvider(widget.assignmentId));
    final l10n = context.l10n;
    final actions = assignmentAsync.whenOrNull(data: _actionButtons);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.deliveryDetailsTitle)),
      bottomNavigationBar: actions == null ? null : StickyActionBar(child: actions),
      body: assignmentAsync.when(
        loading: () => const SkeletonList(count: 4),
        error: (e, _) => ErrorView(message: e is ApiException ? e.message : l10n.deliveryLoadFailed),
        data: (assignment) {
          final phone = assignment.fullAddress?.recipientPhone;
          final mapsUri = _mapsUri(assignment);
          return RefreshIndicator(
            onRefresh: () => ref.refresh(assignmentDetailProvider(widget.assignmentId).future),
            child: ListView(
              padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 24),
              children: [
                // Order number, status and timeline.
                DCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              assignment.subOrderNumber ?? '#${assignment.id}',
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 17),
                            ),
                          ),
                          const SizedBox(width: 8),
                          StatusChip(status: assignment.status),
                        ],
                      ),
                      const SizedBox(height: 12),
                      _timelineRow(l10n.timelineAssigned, assignment.assignedAt),
                      _timelineRow(l10n.timelineAccepted, assignment.acceptedAt),
                      _timelineRow(l10n.timelinePickedUp, assignment.pickedUpAt),
                      _timelineRow(l10n.timelineDelivered, assignment.deliveredAt),
                      _timelineRow(l10n.timelineFailed, assignment.failedAt, color: AppTheme.danger),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                // Customer + call.
                DCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _sectionLabel(l10n.customer),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  assignment.fullAddress?.recipientName ?? assignment.recipientName ?? '-',
                                  style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 15),
                                ),
                                if ((phone ?? '').isNotEmpty) ...[
                                  const SizedBox(height: 2),
                                  // Phone numbers stay LTR inside RTL layouts.
                                  Directionality(
                                    textDirection: TextDirection.ltr,
                                    child: Text(phone!, style: const TextStyle(color: AppTheme.textSecondary)),
                                  ),
                                ],
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          IconButton.filledTonal(
                            icon: const Icon(Icons.call),
                            tooltip: l10n.callCustomer,
                            iconSize: 22,
                            constraints: const BoxConstraints.tightFor(width: 48, height: 48),
                            style: IconButton.styleFrom(
                              backgroundColor: AppTheme.success.withValues(alpha: 0.12),
                              foregroundColor: AppTheme.success,
                            ),
                            onPressed: () => _call(phone),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                // Drop-off address.
                DCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _sectionLabel(l10n.deliveryAddress),
                      const SizedBox(height: 8),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Padding(
                            padding: EdgeInsetsDirectional.only(top: 1),
                            child: Icon(Icons.location_on_outlined, color: AppTheme.primary, size: 20),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  assignment.fullAddress?.formatted ?? assignment.deliveryAddressLine ?? '-',
                                  style: const TextStyle(fontSize: 15, height: 1.4),
                                ),
                                if (assignment.fullAddress?.landmark != null) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    l10n.landmark('${assignment.fullAddress!.landmark}'),
                                    style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],
                      ),
                      if (mapsUri != null) ...[
                        const SizedBox(height: 12),
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            onPressed: () => _openMaps(mapsUri),
                            icon: const Icon(Icons.near_me_outlined, size: 20),
                            label: Text(l10n.openInMaps),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                if (assignment.isCod) ...[
                  const SizedBox(height: 12),
                  DCard(
                    color: AppTheme.warning.withValues(alpha: 0.10),
                    child: Row(
                      children: [
                        const Icon(Icons.payments_outlined, color: AppTheme.warning),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            l10n.codToCollect(assignment.effectiveCodAmount != null && assignment.currency != null
                                ? MoneyFormatter.format(assignment.effectiveCodAmount, assignment.currency)
                                : '-'),
                            style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.warning),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                if (assignment.items.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  DCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        _sectionLabel(l10n.items),
                        const SizedBox(height: 6),
                        ...assignment.items.map((i) => Padding(
                              padding: const EdgeInsets.symmetric(vertical: 4),
                              child: Text(l10n.itemQuantity(i.quantity, i.name)),
                            )),
                      ],
                    ),
                  ),
                ],
                if (assignment.status == 'failed' && assignment.failureReason != null) ...[
                  const SizedBox(height: 12),
                  DCard(
                    color: AppTheme.danger.withValues(alpha: 0.08),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(Icons.error_outline, color: AppTheme.danger),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                l10n.failureReasonValue(failureReasonLabel(l10n, assignment.failureReason!)),
                                style: const TextStyle(fontWeight: FontWeight.w600, color: AppTheme.danger),
                              ),
                              if (assignment.failureNotes != null) ...[
                                const SizedBox(height: 4),
                                Text(assignment.failureNotes!),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _sectionLabel(String text) => Text(
        text,
        style: const TextStyle(
          color: AppTheme.textSecondary,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
      );

  Widget _timelineRow(String label, DateTime? dt, {Color color = AppTheme.primary}) {
    if (dt == null) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: 10),
          Expanded(child: Text(label, style: const TextStyle(fontSize: 13))),
          // Dates/times stay LTR inside RTL layouts.
          Text(
            DateFormatter.dateTime(dt),
            textDirection: TextDirection.ltr,
            style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12),
          ),
        ],
      ),
    );
  }

  /// State-driven primary actions (same handlers and conditions as before);
  /// rendered in the sticky bottom bar. Returns null when there is no action.
  Widget? _actionButtons(Assignment assignment) {
    final l10n = context.l10n;
    switch (assignment.status) {
      case 'assigned':
        return PrimaryButton(label: l10n.acceptDelivery, onPressed: _busy ? null : _accept, loading: _busy);
      case 'accepted':
        return PrimaryButton(label: l10n.markPickedUp, onPressed: _busy ? null : _pickUp, loading: _busy);
      case 'picked_up':
        return Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: _busy ? null : _markFailed,
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppTheme.danger,
                  padding: const EdgeInsetsDirectional.symmetric(horizontal: 8),
                ),
                child: Text(l10n.markFailed, textAlign: TextAlign.center, maxLines: 1, overflow: TextOverflow.ellipsis),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: PrimaryButton(
                label: l10n.confirmDelivery,
                onPressed: _busy ? null : () => _confirmDelivery(assignment),
                loading: _busy,
              ),
            ),
          ],
        );
      default:
        return null;
    }
  }
}
