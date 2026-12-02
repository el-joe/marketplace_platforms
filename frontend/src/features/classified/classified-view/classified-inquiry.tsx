"use client";

import React from "react";
import { useTranslations } from "next-intl";
import { Send, CheckCircle } from "lucide-react";
import CustomerContractModal from "./customer-contract-modal";
import { useInquiryActions } from "./helpers/use-inquiry-actions";
import { INQUIRY_INPUT_ID } from "./helpers/use-contact-actions";

interface ClassifiedInquiryProps {
  sellerName?: string;
  slug: string;
}

export default function ClassifiedInquiry({
  sellerName,
  slug,
}: ClassifiedInquiryProps) {
  const t = useTranslations("classifiedInquiry");
  const {
    message,
    setMessage,
    isSending,
    isSent,
    sendInquiry,
    contract,
    isSigning,
    signError,
    acceptContract,
    closeContract,
  } = useInquiryActions(slug);
  const displaySellerName = sellerName || t("theLister");

  const PRESET_QUESTIONS = [
    t("presetInterested"),
    t("presetLowerPrice"),
    t("presetWhereMeet"),
    t("presetDelivery"),
    t("presetInspectionResult"),
  ];

  const handleChipClick = (text: string) => {
    setMessage(text);
  };

  const handleSend = async (e: React.FormEvent) => {
    e.preventDefault();
    await sendInquiry();
  };

  return (
    <div className="w-full mt-6 pt-5 border-t border-gray-100">
      <h2 className="text-base sm:text-lg font-bold text-gray-900 mb-3">
        {t("askTheLister")}
      </h2>

      {/* Preset question pills */}
      <div className="flex flex-wrap gap-2 mb-3.5">
        {PRESET_QUESTIONS.map((q, idx) => (
          <button
            key={idx}
            type="button"
            onClick={() => handleChipClick(q)}
            className="text-xs sm:text-[13px] font-medium px-3 py-1.5 rounded-full bg-sky-50 hover:bg-sky-100 text-sky-900 border border-sky-200 transition-colors"
          >
            {q}
          </button>
        ))}
      </div>

      {/* Message input bar */}
      <form onSubmit={handleSend} className="flex items-center gap-2">
        <div className="relative flex-1">
          <input
            id={INQUIRY_INPUT_ID}
            type="text"
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            placeholder={t("messagePlaceholder")}
            className="w-full text-xs sm:text-sm px-4 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent placeholder:text-gray-400"
          />
        </div>

        <button
          type="submit"
          disabled={!message.trim() || isSending}
          className={`px-4 sm:px-5 py-2.5 text-xs sm:text-sm font-semibold rounded-lg transition-colors shrink-0 flex items-center gap-1.5 ${
            message.trim()
              ? "bg-brand-600 text-white hover:bg-brand-700 cursor-pointer shadow-xs"
              : "bg-gray-400 text-white cursor-not-allowed"
          }`}
        >
          <span>{t("sendMessage")}</span>
          <Send className="w-3.5 h-3.5" />
        </button>
      </form>

      {/* Sent confirmation notification */}
      {isSent && (
        <div className="mt-2.5 flex items-center gap-1.5 text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 p-2 rounded-lg animate-in fade-in">
          <CheckCircle className="w-4 h-4 text-emerald-600 shrink-0" />
          <span>{t("messageSentTo", { name: displaySellerName })}</span>
        </div>
      )}

      {/* Purchase contract the server asked the customer to accept before the inquiry is sent */}
      <CustomerContractModal
        open={contract !== null}
        contract={contract}
        isSubmitting={isSigning}
        error={signError}
        onAccept={acceptContract}
        onClose={closeContract}
      />
    </div>
  );
}
