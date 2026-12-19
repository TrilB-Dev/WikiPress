/**
  * Mod Manager JS
  *
  * @package: ModPress
  * @subpackage: Admin\Manager\Mods
  * @version 1.0.0
  * @since 1.0.0
  */
(() => {
    /**
     * Global / shared script setup
     *
     * These helpers are reused across the Mod Manager and should remain outside
     * page-specific blocks so shared logic is easy to find.
     * @since 1.0.0
     */
    const wikiManagerRoot = document.querySelector('.wikipress-wiki-manager-tab-content');
    wikiManagerRoot && (() => {

    })();
    /**
     * Wikis page script setup
     *
     * These helpers are specific to the Wikis page.
     * Contains page-specific logic for managing wikis.
     *
     * @since 1.0.0
     */
    const wikiPage = document.querySelector('.wikipress-wikis-page');
    wikiPage && (() => {
        wikiPage.querySelectorAll('.modal[id^="wikipress-wiki-modal"]').forEach((wikiModal) => {
            const permalinkOverride = wikiModal.querySelector('[name="wikipress_wiki[settings][permalink_override]"]');
            const permalinkField = wikiModal.querySelector('[name="wikipress_wiki[settings][permalink]"]');
            const permalinkRow = permalinkField?.closest('tr');

            const updatePermalinkVisibility = () => {
                if (!permalinkRow) {
                    return;
                }

                permalinkRow.hidden = !(permalinkOverride?.checked);
            };

            permalinkOverride?.addEventListener('change', updatePermalinkVisibility);
            updatePermalinkVisibility();
        });

        /**
         * Initializes and handles the actions modal for wiki management, including delete confirmations.
         * @since 1.0.0
         */
        const modal = wikiPage.querySelector('#wikipress-actions-modal');
        if (modal) {


            const form = modal.querySelector('#wikipress-actions-form');
            const actionTitle = modal.querySelector('[data-actions-modal-title]');
            const actionBody = modal.querySelector('[data-actions-modal-body]');
            const actionInput = form?.querySelector('input[name="action"]');
            const nonceInput = form?.querySelector('input[name="wikipress_wiki_nonce"]');
            const wikiIdInput = form?.querySelector('input[name="wikipress_wiki_id"]');
            const wikiPageIdInput = form?.querySelector('input[name="wikipress_wiki_page_id"]');
            const pagesConfirmationWrap = modal.querySelector('[data-actions-pages-confirmation]');
            const pagesConfirmation = modal.querySelector('#confirm_delete_wiki_pages');

            modal.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger || !trigger.dataset) {
                    return;
                }

                const action = trigger.dataset.wikipressAction;
                const wikiId = trigger.dataset.wikiId ?? '';
                const wikiPageId = trigger.dataset.wikiPageId ?? '';
                const nonce = trigger.dataset.wikiNonce ?? '';
                const wikiTitle = trigger.dataset.wikiTitle ?? '';
                const wikiPageTitle = trigger.dataset.wikiPageTitle ?? '';
                const pagesCount = Number.parseInt(trigger.dataset.wikiPagesCount ?? '0', 10);

                if (pagesConfirmation) {
                    pagesConfirmation.checked = true;
                }

                wikiIdInput && (wikiIdInput.value = wikiId);
                wikiPageIdInput && (wikiPageIdInput.value = wikiPageId);
                nonceInput && (nonceInput.value = nonce);

                if ('delete-wiki' === action) {
                    actionInput && (actionInput.value = 'wikipress_delete_wiki');
                    actionTitle && (actionTitle.textContent = `Delete Wiki: ${wikiTitle ? ` ${wikiTitle}` : ''}`);
                    actionBody && (actionBody.textContent = 'Are you sure you want to delete this wiki?');
                    pagesConfirmationWrap && (pagesConfirmationWrap.hidden = !(pagesCount > 0));
                    modal.querySelector('[data-actions-wiki-confirmation]')?.removeAttribute('hidden');
                } else if ('delete-wiki-page' === action) {
                    actionInput && (actionInput.value = 'wikipress_delete_wiki_page');
                    actionTitle && (actionTitle.textContent = `Delete Wiki Page: ${wikiPageTitle ? ` ${wikiPageTitle}` : ''}`);
                    actionBody && (actionBody.textContent = 'Are you sure you want to delete this wiki page?');
                    pagesConfirmationWrap && (pagesConfirmationWrap.hidden = true);
                    modal.querySelector('[data-actions-wiki-confirmation]')?.setAttribute('hidden', '');
                }
            });
        }
    })();
    /**
     * Wiki Folders page script setup
     *
     * @since 1.0.0
     */
    const wikiFoldersPage = document.querySelector('.wikipress-wiki-folders-page');
    wikiFoldersPage && (() => {
        const folderModal = wikiFoldersPage.querySelector('#wikipress-folder-modal');
        const folderForm = folderModal?.querySelector('#wikipress-folder-form');
        const folderModalTitle = folderModal?.querySelector('[data-folder-modal-title]');
        const termIdInput = folderForm?.querySelector('[name="wikipress_folder[term_id]"]');
        const nameInput = folderForm?.querySelector('[name="wikipress_folder[name]"]');
        const slugInput = folderForm?.querySelector('[name="wikipress_folder[slug]"]');
        const descriptionInput = folderForm?.querySelector('[name="wikipress_folder[description]"]');
        const parentSelect = folderForm?.querySelector('[name="wikipress_folder[parent]"]');
        const imageInput = folderForm?.querySelector('[name="wikipress_folder[image]"]');

        const resetFolderMediaPreview = () => {
            if (!imageInput) {
                return;
            }
            const wrapper = imageInput.closest('[data-wikipress-media-wrapper="true"]');
            wrapper?.querySelector('[data-wikipress-media-preview-container="true"]')?.classList.add('d-none');
            const removeButton = wrapper?.querySelector('[data-wikipress-media-remove]');
            removeButton?.classList.add('d-none');
        };

        folderModal?.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const action = trigger?.dataset?.wikipressFolderAction ?? 'create';
            const termId = String(trigger?.dataset?.folderId ?? '0');

            parentSelect?.querySelectorAll('option').forEach((option) => {
                option.disabled = false;
            });

            if ('edit' === action) {
                termIdInput && (termIdInput.value = termId);
                nameInput && (nameInput.value = trigger.dataset.folderName ?? '');
                slugInput && (slugInput.value = trigger.dataset.folderSlug ?? '');
                descriptionInput && (descriptionInput.value = trigger.dataset.folderDescription ?? '');
                parentSelect && (parentSelect.value = trigger.dataset.folderParent ?? '');
                imageInput && (imageInput.value = trigger.dataset.folderImage ?? '');
                folderModalTitle && (folderModalTitle.textContent = `Edit Folder: ${trigger.dataset.folderName ?? ''}`);

                parentSelect?.querySelectorAll('option').forEach((option) => {
                    if (option.value === termId) {
                        option.disabled = true;
                    }
                });

                if (imageInput?.value && typeof window.wp?.media?.attachment === 'function') {
                    const wrapper = imageInput.closest('[data-wikipress-media-wrapper="true"]');
                    const previewContainer = wrapper?.querySelector('[data-wikipress-media-preview-container="true"]');
                    const previewImage = wrapper?.querySelector('[data-wikipress-media-preview-image="true"]');
                    const removeButton = wrapper?.querySelector('[data-wikipress-media-remove]');
                    window.wp.media.attachment(imageInput.value).fetch({
                        success: (model) => {
                            const url = model?.attributes?.url || '';
                            if (previewImage) {
                                previewImage.src = url;
                            }
                            previewContainer?.classList.toggle('d-none', !url);
                            removeButton?.classList.toggle('d-none', !url);
                        },
                    });
                } else {
                    resetFolderMediaPreview();
                }
                return;
            }

            folderForm?.reset();
            termIdInput && (termIdInput.value = '0');
            folderModalTitle && (folderModalTitle.textContent = 'Create Folder');
            resetFolderMediaPreview();
        });

        const actionsModal = wikiFoldersPage.querySelector('#wikipress-actions-modal');
        if (actionsModal) {
            const form = actionsModal.querySelector('#wikipress-actions-form');
            const actionInput = form?.querySelector('[name="action"]');
            const nonceInput = form?.querySelector('[name="wikipress_folder_nonce"]');
            const folderIdInput = form?.querySelector('[name="wikipress_folder_id"]');
            const title = actionsModal.querySelector('[data-actions-modal-title]');
            const body = actionsModal.querySelector('[data-actions-modal-body]');

            actionsModal.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger?.dataset) {
                    return;
                }

                if ('delete-folder' === trigger.dataset.wikipressAction) {
                    actionInput && (actionInput.value = 'wikipress_delete_folders');
                    nonceInput && (nonceInput.value = trigger.dataset.folderNonce ?? '');
                    folderIdInput && (folderIdInput.value = trigger.dataset.folderId ?? '0');
                    title && (title.textContent = `Delete Folder: ${trigger.dataset.folderTitle ?? ''}`);
                    body && (body.textContent = 'Are you sure you want to delete this folder?');
                }
            });
        }
    })();
    const wikiTagsPage = document.querySelector('.wikipress-wiki-tags-page');
    wikiTagsPage && (() => {

    })();

})();