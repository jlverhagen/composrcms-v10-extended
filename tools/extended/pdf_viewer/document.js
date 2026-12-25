// Keep old Comcode iframe URLs working while loading a matched viewer and worker.
(function () {
    const main = document.querySelector("main");
    const raw = new URL(location.href).searchParams.get("file");
    if (!raw || !raw.trim()) return;

    let pdf;
    try {
        pdf = new URL(raw, new URL("../../../", location.href));
    } catch {
        return;
    }
    if (!["https:", "http:"].includes(pdf.protocol) || pdf.username || pdf.password) return;

    const link = document.createElement("a");
    link.href = pdf.href;
    link.target = "_blank";
    link.rel = "noopener noreferrer";
    link.textContent = "Open PDF on " + pdf.host;
    main.replaceChildren(link);
    if (pdf.origin !== location.origin) return;

    const frame = document.createElement("iframe");
    frame.title = "PDF document";
    frame.referrerPolicy = "no-referrer";
    const viewer = new URL("../@VERSION@/web/viewer.html", location.href);
    viewer.searchParams.set("file", pdf.href);
    viewer.hash = location.hash || "#zoom=90";
    document.addEventListener("webviewerloaded", event => {
        if (event.detail?.source !== frame.contentWindow) return;
        const options = frame.contentWindow.PDFViewerApplicationOptions;
        options.set("disablePreferences", true);
        options.set("enableScripting", false);
        options.set("enableXfa", false);
        const app = frame.contentWindow.PDFViewerApplication;
        const unavailable = ({ message } = {}) => {
            frame.remove();
            main.replaceChildren(message || "PDF preview unavailable.", " ", link);
            main.hidden = false;
        };
        app.initializedPromise.then(() => {
            app.eventBus.on("documenterror", unavailable);
            main.hidden = true;
        }).catch(() => unavailable());
    });
    frame.src = viewer.href;
    document.body.append(frame);
})();
