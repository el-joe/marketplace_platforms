import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';

/// Camera / gallery choice for the AI photo features, then the pick itself.
/// Returns null when the user cancels. Web has no camera source: gallery only.
Future<XFile?> pickAiPhoto(
  BuildContext context, {
  required String title,
  String? subtitle,
  String? note,
  String id = 'ai.photo',
  double maxWidth = 1600,
}) async {
  final l10n = context.l10n;
  final source = kIsWeb
      ? ImageSource.gallery
      : await NawyBottomSheet.show<ImageSource>(
          context,
          title: title,
          id: '$id.sheet',
          child: Builder(builder: (context) {
            final c = context.colors;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              mainAxisSize: MainAxisSize.min,
              children: [
                if (subtitle != null) ...[
                  Text(subtitle, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                  const SizedBox(height: NawySpace.s16),
                ],
                NawyButton(
                  id: '$id.camera',
                  label: l10n.aiTakePhoto,
                  icon: LucideIcons.camera,
                  expand: true,
                  onPressed: () => Navigator.of(context).pop(ImageSource.camera),
                ),
                const SizedBox(height: NawySpace.s12),
                NawyButton(
                  id: '$id.gallery',
                  label: l10n.aiChooseGallery,
                  icon: LucideIcons.image,
                  style: NawyButtonStyle.secondary,
                  expand: true,
                  onPressed: () => Navigator.of(context).pop(ImageSource.gallery),
                ),
                if (note != null) ...[
                  const SizedBox(height: NawySpace.s12),
                  Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Icon(LucideIcons.shieldCheck, size: NawySize.iconSm, color: c.iconSecondary),
                    const SizedBox(width: NawySpace.s6),
                    Expanded(child: Text(note, style: NawyText.bodySm.copyWith(color: c.textTertiary))),
                  ]),
                ],
              ],
            );
          }),
        );
  if (source == null) return null;
  try {
    return await ImagePicker().pickImage(source: source, imageQuality: 85, maxWidth: maxWidth, maxHeight: maxWidth);
  } catch (_) {
    // Camera/photos permission denied or no camera: nothing to do.
    return null;
  }
}

/// Small "Beta" / "AI" pill.
class AiPill extends StatelessWidget {
  const AiPill(this.label, {super.key});

  final String label;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: 2),
      decoration: BoxDecoration(color: c.brandAccentSubtle, borderRadius: BorderRadius.circular(NawyRadius.full)),
      child: Text(label, style: NawyText.micro.copyWith(color: c.textPrimary, fontWeight: FontWeight.w700)),
    );
  }
}
