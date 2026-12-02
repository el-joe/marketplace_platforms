import '../../core/utils/json_num.dart';

class TicketMessage {
  final String id;
  final String? message;
  final DateTime? createdAt;

  TicketMessage({required this.id, this.message, this.createdAt});

  factory TicketMessage.fromJson(Map<String, dynamic> json) => TicketMessage(
        id: '${json['id']}',
        message: json['message'] as String?,
        createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
      );
}

class SupportTicket {
  final String id;
  final String ticketNumber;
  final String? category;
  final String? priority;
  final String? status;
  final String? subject;
  final String? relatedAssignmentId;
  final DateTime? createdAt;
  final DateTime? resolvedAt;
  final int? satisfactionRating;
  final String? satisfactionComment;
  final List<TicketMessage> messages;

  SupportTicket({
    required this.id,
    required this.ticketNumber,
    this.category,
    this.priority,
    this.status,
    this.subject,
    this.relatedAssignmentId,
    this.createdAt,
    this.resolvedAt,
    this.satisfactionRating,
    this.satisfactionComment,
    this.messages = const [],
  });

  factory SupportTicket.fromJson(Map<String, dynamic> json) => SupportTicket(
        id: '${json['id']}',
        ticketNumber: json['ticket_number'] as String? ?? '',
        category: json['category'] as String?,
        priority: json['priority'] as String?,
        status: json['status'] as String?,
        subject: json['subject'] as String?,
        relatedAssignmentId: json['related_assignment_id']?.toString(),
        createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
        resolvedAt: json['resolved_at'] != null ? DateTime.tryParse(json['resolved_at']) : null,
        satisfactionRating: asInt(json['satisfaction_rating']),
        satisfactionComment: json['satisfaction_comment'] as String?,
        messages: (json['messages'] as List? ?? [])
            .map((e) => TicketMessage.fromJson(e as Map<String, dynamic>))
            .toList(),
      );
}
