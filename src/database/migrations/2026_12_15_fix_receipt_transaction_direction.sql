UPDATE transactions AS cashbook
INNER JOIN inventory_receipts AS receipt
    ON cashbook.ref_type = 'inventory_receipt'
    AND cashbook.ref_id = receipt.id
SET cashbook.type = CASE
    WHEN receipt.type = 'OUT' THEN 'income'
    WHEN receipt.type = 'IN' THEN 'expense'
END
WHERE (receipt.type = 'OUT' AND cashbook.type = 'expense')
   OR (receipt.type = 'IN' AND cashbook.type = 'income');
