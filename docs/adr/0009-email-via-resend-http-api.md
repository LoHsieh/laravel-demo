# Email 透過 Resend 的 HTTP API 寄出，沒有自有網域

規格要求實作前查證 Render 免費方案是否允許 SMTP。查證結果（2026-12-09）：

- Render 的免費 web service 自 2025-09-26 起封鎖對外的 SMTP 連線（25、465、587 埠），連線會逾時而不是立即失敗。付費方案可用 465、587。寄信服務的 HTTP API 走 443 埠，不受影響。（[Render changelog](https://render.com/changelog/free-web-services-will-no-longer-allow-outbound-traffic-to-smtp-ports)、[Can I send email over SMTP from Render?](https://render.com/articles/can-i-send-email-over-smtp-from-render)）
- Resend 免費方案每天 100 封、每月 3,000 封。沒有驗證網域時只能以 `onboarding@resend.dev` 寄出，而且只能寄到 Resend 帳號本人的 Email，寄給其他人會被拒絕（403）。（[Account quotas and limits](https://resend.com/docs/knowledge-base/account-quotas-and-limits)、[403 error using resend.dev domain](https://resend.com/docs/knowledge-base/403-error-resend-dev-domain)）

因此線上改用 Resend 的 HTTP API，以 Laravel 內建的 `resend` mailer（`resend/resend-php`）寄信。我們選 Resend 是因為已經有帳號，Laravel 也直接支援。

**這個專案沒有自有網域，將來也不會有。**因此線上一直停在 Resend 的測試模式：寄件人是 `onboarding@resend.dev`，只有 Resend 帳號本人的 Email 收得到信。訂單成立、付款成功、已出貨與重設密碼信的程式照常寄出，以帳號本人的 Email 註冊顧客就能在線上實際收到。

四封信都透過 Queue 寄出（訂單 Email 在資料庫交易提交後才放進 Queue）。寄給其他顧客時，Resend 拒收只會讓 Queue 的工作失敗，不影響結帳、付款通知與後台操作。重設密碼信原本是在請求中直接寄出，也一併改走 Queue：否則寄給其他人會讓申請頁面出錯，而且只有已註冊的 Email 會出錯，等於透露誰是會員。

## Considered Options

- **SMTP**：Render 免費方案不允許。
- **Brevo、Mailjet**：只要驗證單一寄件信箱、不需要網域，就能寄給任何人（每天 300 封、200 封）。但需要另外註冊帳號，也要加裝 Symfony 的 mailer bridge；demo 只需要證明信件會在對的時機寄出，帳號本人收得到就足夠。
- **升級 Render 付費方案改用 SMTP**：違背長期免費上線的前提。

## Consequences

- 公開的顧客測試帳號與其他人註冊的帳號都收不到信。Queue 的工作會在 Resend 回應 403 後重試，用完 `--tries=3` 後記入 `failed_jobs`，Render 的 log 會出現失敗紀錄，這是預期中的。
- 線上必須設定 `MAIL_MAILER=resend`、`RESEND_API_KEY`，寄件人 `MAIL_FROM_ADDRESS` 必須是 `onboarding@resend.dev`。本機與測試維持 `log`、`array` mailer，不會連到 Resend。
- 每天最多 100 封，包含寄給其他人而被拒絕的嘗試是否計入以 Resend 後台為準。超過額度時 Resend 回應 429，同樣只會讓 Queue 的工作失敗。
- 將來若要讓所有顧客都收到信，改用 Brevo 等可驗證單一寄件信箱的服務，只需加裝對應的 mailer 並調整環境變數，寄信的程式不用改。
