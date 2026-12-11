<?php defined('ABSPATH') || exit; ?>

<section class="forms-ia-settings-section">

    <div class="forms-ia-section-info">

        <h2>Motor de Inteligencia Artificial</h2>

        <p>
            Clasificación semántica, scoring y enriquecimiento
            corporativo de leads.
        </p>

    </div>

    <div class="forms-ia-section-card">

        <div class="forms-ia-field">

            <label for="forms_ia_openai_api_key">
                OpenAI API Key
            </label>

            <input
                type="password"
                id="forms_ia_openai_api_key"
                name="forms_ia_openai_api_key"
                value="<?php echo esc_attr($values['openai_api_key']); ?>"
                placeholder="sk-proj-..."
            >

            <p>La clave se almacena cifrada.</p>

        </div>

        <div class="forms-ia-grid-2">

            <div class="forms-ia-field">

                <label for="forms_ia_openai_model">
                    Modelo LLM
                </label>

                <select
                    id="forms_ia_openai_model"
                    name="forms_ia_openai_model"
                >

                    <option
                        value="gpt-4o-mini"
                        <?php selected(
                            $values['openai_model'],
                            'gpt-4o-mini'
                        ); ?>
                    >
                        gpt-4o-mini (rápido y económico)
                    </option>

                    <option
                        value="gpt-4o"
                        <?php selected(
                            $values['openai_model'],
                            'gpt-4o'
                        ); ?>
                    >
                        gpt-4o (mayor profundidad)
                    </option>

                </select>

            </div>

            <div class="forms-ia-field">

                <label for="forms_ia_spam_threshold">
                    Umbral de Cualificación
                </label>

                <input
                    type="number"
                    id="forms_ia_spam_threshold"
                    name="forms_ia_spam_threshold"
                    min="1"
                    max="90"
                    value="<?php echo esc_attr(
                        $values['spam_threshold']
                    ); ?>"
                >

                <p>
                    Score mínimo para considerar el lead cualificado.
                    Predeterminado: 30.
                </p>

            </div>

        </div>

        <div class="forms-ia-check-card">

            <input
                type="hidden"
                name="forms_ia_test_mode_send_all"
                value="0"
            >

            <label>

                <input
                    type="checkbox"
                    name="forms_ia_test_mode_send_all"
                    value="1"
                    <?php checked(
                        $values['test_mode_send_all'],
                        '1'
                    ); ?>
                >

                <span>
                    Modo de Pruebas Activo
                    (procesar y despachar todos los mensajes)
                </span>

            </label>

            <p>
                Úselo durante validaciones para no descartar mensajes
                por score o sospecha de spam.
            </p>

        </div>

        <div class="forms-ia-field">

            <label for="forms_ia_custom_system_prompt">
                Contexto Comercial Personalizado
            </label>

            <textarea
                id="forms_ia_custom_system_prompt"
                name="forms_ia_custom_system_prompt"
                rows="5"
                placeholder="Describa la actividad, catálogo y criterios comerciales del negocio..."
            ><?php echo esc_textarea(
                $values['custom_system_prompt']
            ); ?></textarea>

            <p>
                Este contexto se incorpora al prompt de análisis del lead.
            </p>

        </div>

    </div>

</section>