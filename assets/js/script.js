// Máscaras de input
document.addEventListener('DOMContentLoaded', function() {
    // Máscara de CPF
    const cpfInputs = document.querySelectorAll('input[name="cpf"], input[name="cpf_conjuge"]');
    cpfInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                e.target.value = value;
            }
        });
    });
    
    // Máscara de Telefone
    const telefoneInputs = document.querySelectorAll('input[name="telefone"], input[name="celular"], input[name="telefone_conjuge"], input[name="celular_conjuge"], input[name="telefone_comercial"], input[name="celular_comercial"], input[name="telefone_comercial_conjuge"], input[name="celular_comercial_conjuge"]');
    telefoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                if (value.length <= 10) {
                    value = value.replace(/(\d{2})(\d)/, '($1) $2');
                    value = value.replace(/(\d{4})(\d)/, '$1-$2');
                } else {
                    value = value.replace(/(\d{2})(\d)/, '($1) $2');
                    value = value.replace(/(\d{5})(\d)/, '$1-$2');
                }
                e.target.value = value;
            }
        });
    });
    
    // Máscara de CEP
    const cepInputs = document.querySelectorAll('input[name="cep_residencial"], input[name="cep_conjuge"]');
    cepInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 8) {
                value = value.replace(/(\d{5})(\d)/, '$1-$2');
                e.target.value = value;
            }
        });
    });
    
    // Máscara de Data
    const dataInputs = document.querySelectorAll('input[name="data_nascimento"], input[name="data_nascimento_conjuge"], input[name="cliente_desde"], input[name="cliente_desde_conjuge"]');
    dataInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 8) {
                value = value.replace(/(\d{2})(\d)/, '$1/$2');
                value = value.replace(/(\d{2})(\d)/, '$1/$2');
                e.target.value = value;
            }
        });
    });
    
    // Máscara de dinheiro
    const dinheiroInputs = document.querySelectorAll('input[name="salario"], input[name="salario_conjuge"], input[name="valor_aluguel"], input[name="valor_venda"], input[name="valor_condominio"], input[name="valor_iptu"]');
    dinheiroInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value) {
                value = (parseInt(value) / 100).toFixed(2);
                value = value.replace('.', ',');
                value = value.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
                e.target.value = value;
            }
        });
    });
});

// Confirmação de exclusão
function confirmarExclusao(mensagem) {
    return confirm(mensagem || 'Tem certeza que deseja excluir este registro?');
}

// Validação de formulário
function validarFormulario(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const requiredInputs = form.querySelectorAll('[required]');
    let valid = true;
    
    requiredInputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'red';
            valid = false;
        } else {
            input.style.borderColor = '#ced4da';
        }
    });
    
    if (!valid) {
        alert('Por favor, preencha todos os campos obrigatórios.');
    }
    
    return valid;
}

// Busca de CEP via ViaCEP
async function buscarCEP(cep, prefixo = '') {
    cep = cep.replace(/\D/g, '');
    
    if (cep.length !== 8) {
        return;
    }
    
    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        const data = await response.json();
        
        if (!data.erro) {
            if (prefixo) {
                document.querySelector(`input[name="${prefixo}_endereco"]`).value = data.logradouro;
                document.querySelector(`input[name="${prefixo}_bairro"]`).value = data.bairro;
                document.querySelector(`input[name="${prefixo}_cidade"]`).value = data.localidade;
                document.querySelector(`input[name="${prefixo}_estado"]`).value = data.uf;
            } else {
                document.querySelector('input[name="endereco"]').value = data.logradouro;
                document.querySelector('input[name="bairro"]').value = data.bairro;
                document.querySelector('input[name="cidade"]').value = data.localidade;
                document.querySelector('input[name="estado"]').value = data.uf;
            }
        }
    } catch (error) {
        console.error('Erro ao buscar CEP:', error);
    }
}

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
});

// Sidebar toggle para mobile
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('active');
}

// Print functionality
function imprimirPagina() {
    window.print();
}
