const matrixA = [
    [1, 2, 3],
    [4, 5, 6]
];

const matrixB = [
    [7, 8],
    [9, 10],
    [11, 12]
];


function matrixSum(mat1, mat2) {
    let matR = [];
    for (let i = 0; i < mat1.length; i++) {
        matR[i] = [];
        for (let j = 0; j < mat2[0].length; j++) {
            let sum = 0;
            for (let k = 0; k < mat1[0].length; k++) {
                sum += mat1[i][k] * mat2[k][j];
            }
            matR[i][j] = sum;
        }
    }
    return matR;
}

console.log(matrixSum(matrixA, matrixB));