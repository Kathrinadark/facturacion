<style>
    /* ===== Estilos para Cartera ===== */
.cartera-container {
    padding: 20px;
    background: #f4f8ff;
    border-radius: 10px;
}

.cartera-container h1 {
    color: #2d4a9d;
    display: flex;
    align-items: center;
    gap: 10px;
}

.cartera-options {
    margin: 20px 0;
    display: flex;
    gap: 15px;
}

.btn-cartera {
    background: #2d4a9d;
    color: white;
    padding: 10px 15px;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.3s;
}

.btn-cartera:hover {
    background: #1b2f66;
}

.cartera-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
}

.cartera-table th,
.cartera-table td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: center;
}

.status.pendiente {
    background: #ffcc00;
    padding: 5px 10px;
    border-radius: 5px;
    color: #333;
}

.btn-action {
    margin: 0 5px;
    padding: 6px 8px;
    border-radius: 5px;
    text-decoration: none;
    color: white;
}

.btn-action.pagar {
    background: #28a745;
}

.btn-action.ver {
    background: #007bff;
}

</style>
<div class="cartera-container">
    <h1><i class="fas fa-wallet"></i> Cartera</h1>
    <p>Aquí podrás gestionar las cuotas, abonos y pagos pendientes de tus clientes.</p>

    <div class="cartera-options">
        <a href="template.php?page=registrar_cuotas" class="btn-cartera">
            <i class="fas fa-plus-circle"></i> Registrar Cuotas
        </a>
        <a href="template.php?page=abonos" class="btn-cartera">
            <i class="fas fa-hand-holding-usd"></i> Abonos
        </a>
        <a href="template.php?page=anticipos" class="btn-cartera">
            <i class="fas fa-piggy-bank"></i> Anticipos
        </a>
        <a href="template.php?page=pagare" class="btn-cartera">
            <i class="fas fa-file-signature"></i> Pagaré
        </a>
    </div>

    <table class="cartera-table">
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Factura</th>
                <th>Cuota</th>
                <th>Saldo</th>
                <th>Fecha Límite</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Juan Pérez</td>
                <td>#1001</td>
                <td>$50.000</td>
                <td>$30.000</td>
                <td>15/09/2025</td>
                <td><span class="status pendiente">Pendiente</span></td>
                <td>
                    <a href="#" class="btn-action pagar"><i class="fas fa-money-bill-wave"></i></a>
                    <a href="#" class="btn-action ver"><i class="fas fa-eye"></i></a>
                </td>
            </tr>
        </tbody>
    </table>
</div>
